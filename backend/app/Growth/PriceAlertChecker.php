<?php

namespace App\Growth;

use App\Jobs\SendSms;
use App\Models\PriceAlert;
use Illuminate\Support\Facades\DB;

/**
 * After each publish: alerts whose target has been crossed fire once (SMS) and turn off.
 * Only fresh prices count, so a stale source cannot fire an alert.
 */
class PriceAlertChecker
{
    /** @param array<string, array{price: float, stale: bool}> $quotes snapshot quotes by slug */
    public function check(array $quotes): int
    {
        $fresh = array_filter($quotes, fn ($q) => ! ($q['stale'] ?? false));
        if ($fresh === []) {
            return 0;
        }

        $alerts = PriceAlert::query()
            ->where('is_active', true)
            ->whereHas('instrument', fn ($q) => $q->whereIn('slug', array_keys($fresh)))
            ->with(['instrument:id,slug,name_fa,unit,decimals', 'user:id,mobile'])
            ->get();

        $fired = 0;
        foreach ($alerts as $alert) {
            $price = (float) $fresh[$alert->instrument->slug]['price'];
            $crossed = $alert->direction === 'above' ? $price >= $alert->target_price : $price <= $alert->target_price;
            if (! $crossed) {
                continue;
            }
            // Turn off first, atomically: a parallel run must not send twice.
            $won = DB::table('price_alerts')->where('id', $alert->id)->where('is_active', true)
                ->update(['is_active' => false, 'triggered_at' => now(), 'triggered_price' => $price, 'updated_at' => now()]);
            if (! $won || ! $alert->user?->mobile) {
                continue;
            }
            $fired++;
            $formatted = number_format($price, $alert->instrument->unit === 'irt' ? 0 : (int) $alert->instrument->decimals);
            $unit = ['irt' => 'تومان', 'usd' => 'دلار'][$alert->instrument->unit] ?? '';
            SendSms::dispatch($alert->user->mobile, 'price_alert', [$alert->instrument->name_fa, trim("{$formatted} {$unit}")]);
        }

        return $fired;
    }
}
