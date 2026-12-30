<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Instrument;
use App\Models\PriceAlert;
use App\Pricing\PriceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class PriceAlertController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $alerts = $request->user()->priceAlerts()->with('instrument:id,slug,name_fa,unit,decimals')
            ->orderByDesc('is_active')->latest()->limit(50)->get();

        return response()->json(['alerts' => $alerts->map(fn (PriceAlert $a) => $this->json($a))]);
    }

    /** POST {slug, target}: "above" if the target is over the current price, else "below". */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string'],
            'target' => ['required', 'numeric', 'gt:0'],
        ]);
        $instrument = Instrument::where('slug', $data['slug'])->where('is_visible', true)->first()
            ?? throw ValidationException::withMessages(['slug' => 'این قیمت پیدا نشد.']);
        $current = Cache::get(PriceService::SNAPSHOT_KEY)['quotes'][$instrument->slug]['price'] ?? null;
        if ($current === null) {
            throw ValidationException::withMessages(['slug' => 'قیمت این مورد فعلاً در دسترس نیست.']);
        }
        if ((float) $data['target'] == (float) $current) {
            throw ValidationException::withMessages(['target' => 'قیمت هدف با قیمت فعلی یکی است.']);
        }
        if ($request->user()->priceAlerts()->where('is_active', true)->count() >= PriceAlert::MAX_ACTIVE_PER_USER) {
            throw ValidationException::withMessages(['target' => 'حداکثر ۱۰ هشدار فعال می‌توانید داشته باشید.']);
        }

        $alert = $request->user()->priceAlerts()->create([
            'is_active' => true,
            'instrument_id' => $instrument->id,
            'direction' => $data['target'] > $current ? 'above' : 'below',
            'target_price' => $data['target'],
            'price_at_creation' => $current,
        ]);

        return response()->json($this->json($alert->load('instrument')), 201);
    }

    public function destroy(Request $request, PriceAlert $alert): JsonResponse
    {
        abort_unless($alert->user_id === $request->user()->id, 404);
        $alert->delete();

        return response()->json(['ok' => true]);
    }

    private function json(PriceAlert $a): array
    {
        return [
            'id' => $a->id,
            'slug' => $a->instrument->slug,
            'name' => $a->instrument->name_fa,
            'unit' => $a->instrument->unit,
            'decimals' => $a->instrument->decimals,
            'direction' => $a->direction,
            'target' => $a->target_price,
            'price_at_creation' => $a->price_at_creation,
            'active' => $a->is_active,
            'triggered_at' => $a->triggered_at?->toIso8601String(),
            'triggered_price' => $a->triggered_price,
            'created_at' => $a->created_at->toIso8601String(),
        ];
    }
}
