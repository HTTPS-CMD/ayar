<?php

namespace App\Shop;

use App\Models\PricingSetting;
use App\Models\Product;
use App\Pricing\PriceService;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Price of a bar or coin, always from the live snapshot (never stored on the product):
 *
 *   P = round(W × rate × (1 + m) + F)
 *
 * W weight in grams, rate the per-gram price of the same metal and purity, m the making charge
 * of this product (brand, weight, make), F a fixed fee for packaging. Rounded to round.product.
 */
class ProductPricer
{
    private ?array $snapshot = null;

    private ?float $step = null;

    /** @return array{price:int, base_slug:string, base_rate:float, reference_rate:?float, metal_value:float, wage:float, fixed_fee:int, rounding:float, at:?string, stale:bool} */
    public function price(Product $p): array
    {
        $quotes = $this->snapshot()['quotes'] ?? [];
        $base = $quotes[$p->baseSlug()] ?? throw new RuntimeException("No live price for {$p->baseSlug()}");

        $metal = $p->weight_grams * $base['price'];
        $wage = $metal * $p->wage_pct;
        $raw = $metal + $wage + $p->fixed_fee;
        $step = $this->step();
        $price = (int) (round($raw / $step) * $step);

        return [
            'price' => $price,
            'base_slug' => $p->baseSlug(),
            'base_rate' => (float) $base['price'],
            'reference_rate' => isset($quotes[$p->referenceSlug()]) ? (float) $quotes[$p->referenceSlug()]['price'] : null,
            'metal_value' => round($metal),
            'wage' => round($wage),
            'fixed_fee' => $p->fixed_fee,
            'rounding' => $price - $raw,
            'at' => $base['at'] ?? null,
            'stale' => (bool) ($base['stale'] ?? false),
        ];
    }

    public function tryPrice(Product $p): ?array
    {
        try {
            return $this->price($p);
        } catch (RuntimeException) {
            return null;
        }
    }

    /** Forget the cached snapshot (between requests in long-running workers and tests). */
    public function refresh(): static
    {
        $this->snapshot = null;
        $this->step = null;

        return $this;
    }

    private function snapshot(): array
    {
        return $this->snapshot ??= Cache::get(PriceService::SNAPSHOT_KEY) ?? [];
    }

    private function step(): float
    {
        return $this->step ??= (float) (PricingSetting::where('key', 'round.product')->value('value') ?: 1000);
    }
}
