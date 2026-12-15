<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Instrument;
use App\Models\Product;
use App\Shop\ProductPricer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ShopController extends Controller
{
    public function __construct(private ProductPricer $pricer) {}

    /** GET /api/v1/products?metal=&brand=&make=&purity=&min_weight=&max_weight=&sort=price|-price|weight|-weight */
    public function index(Request $request): JsonResponse
    {
        $f = $request->validate([
            'metal' => ['nullable', Rule::in(array_keys(Product::METALS))],
            'brand' => ['nullable', 'string', 'max:60'],
            'make' => ['nullable', Rule::in(array_keys(Product::MAKES))],
            'purity' => ['nullable', 'numeric'],
            'min_weight' => ['nullable', 'numeric', 'min:0'],
            'max_weight' => ['nullable', 'numeric', 'min:0'],
            'sort' => ['nullable', Rule::in(['price', '-price', 'weight', '-weight'])],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'ids' => ['nullable', 'string', 'max:500'],
        ]);

        $products = Product::active()->with('brand')
            ->when($f['ids'] ?? null, fn ($q, $v) => $q->whereIn('id', array_map('intval', explode(',', $v))))
            ->when($f['metal'] ?? null, fn ($q, $v) => $q->where('metal', $v))
            ->when($f['brand'] ?? null, fn ($q, $v) => $q->whereHas('brand', fn ($b) => $b->where('slug', $v)))
            ->when($f['make'] ?? null, fn ($q, $v) => $q->where('make', $v))
            ->when($f['purity'] ?? null, fn ($q, $v) => $q->where('purity', $v))
            ->when($f['min_weight'] ?? null, fn ($q, $v) => $q->where('weight_grams', '>=', $v))
            ->when($f['max_weight'] ?? null, fn ($q, $v) => $q->where('weight_grams', '<=', $v))
            ->orderBy('sort')->orderBy('id')
            ->get()
            ->map(fn (Product $p) => $this->card($p))
            ->filter(fn ($p) => $p['price'] !== null);

        $products = match ($f['sort'] ?? null) {
            'price' => $products->sortBy('price'),
            '-price' => $products->sortByDesc('price'),
            'weight' => $products->sortBy('weight_grams'),
            '-weight' => $products->sortByDesc('weight_grams'),
            default => $products,
        };
        if ($f['limit'] ?? null) {
            $products = $products->take($f['limit']);
        }

        return response()->json(['products' => $products->values()]);
    }

    /** GET /api/v1/products/{slug} — with the full price breakdown. */
    public function show(string $slug): JsonResponse
    {
        $p = Product::active()->with('brand')->where('slug', $slug)->firstOrFail();
        $price = $this->pricer->tryPrice($p);
        $base = Instrument::where('slug', $p->baseSlug())->value('name_fa');

        return response()->json($this->card($p) + [
            'description' => $p->description,
            'specs' => $p->specs ?? [],
            'breakdown' => $price ? [
                'base_slug' => $price['base_slug'],
                'base_name' => $base,
                'base_rate' => $price['base_rate'],
                'metal_value' => $price['metal_value'],
                'wage_pct' => $p->wage_pct,
                'wage' => $price['wage'],
                'fixed_fee' => $price['fixed_fee'],
                'rounding' => round($price['rounding']),
                'at' => $price['at'],
                'stale' => $price['stale'],
            ] : null,
        ]);
    }

    /** GET /api/v1/brands */
    public function brands(): JsonResponse
    {
        return response()->json(['brands' => Brand::where('is_active', true)->orderBy('sort')->get(['slug', 'name_fa', 'country_fa', 'logo'])
            ->map(fn ($b) => ['slug' => $b->slug, 'name' => $b->name_fa, 'country' => $b->country_fa, 'logo' => $b->logo ? Storage::disk('public')->url($b->logo) : null])]);
    }

    private function card(Product $p): array
    {
        $price = $this->pricer->tryPrice($p);

        return [
            'id' => $p->id,
            'slug' => $p->slug,
            'name' => $p->name_fa,
            'metal' => $p->metal,
            'brand' => $p->brand ? ['slug' => $p->brand->slug, 'name' => $p->brand->name_fa] : null,
            'weight_grams' => $p->weight_grams,
            'weight_label' => $p->weightLabel(),
            'purity' => $p->purity,
            'make' => $p->make,
            'make_label' => Product::MAKES[$p->make] ?? $p->make,
            'badge' => $p->badge_fa,
            'in_stock' => $p->stock > 0,
            'stock' => min($p->stock, 99),
            'is_sample' => $p->is_sample,
            'images' => collect($p->images ?? [])->map(fn ($path) => Storage::disk('public')->url($path))->values(),
            'price' => $price['price'] ?? null,
            'price_at' => $price['at'] ?? null,
            'price_stale' => $price['stale'] ?? null,
        ];
    }
}
