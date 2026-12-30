<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Post;
use App\Models\Product;
use App\Models\SellRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Records for the admin command palette (Ctrl+K): orders, products, customers, sell requests and posts. */
class PaletteController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()?->is_admin, 403);

        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
        $results = [];

        foreach (Order::where(fn ($w) => $w->where('code', 'ilike', $like)->orWhere('recipient_name', 'ilike', $like)->orWhere('recipient_mobile', 'like', $like))
            ->latest('id')->limit(5)->get() as $o) {
            $results[] = ['group' => 'سفارش‌ها', 'label' => "{$o->code} · {$o->recipient_name}", 'hint' => Order::STATUSES[$o->status] ?? $o->status,
                'url' => route('filament.admin.resources.orders.view', $o)];
        }
        foreach (Product::where(fn ($w) => $w->where('name_fa', 'ilike', $like)->orWhere('slug', 'ilike', $like))->orderBy('sort')->limit(5)->get() as $p) {
            $results[] = ['group' => 'محصولات', 'label' => $p->name_fa, 'hint' => Product::METALS[$p->metal] ?? $p->metal,
                'url' => route('filament.admin.resources.products.edit', $p)];
        }
        foreach (User::where(fn ($w) => $w->where('name', 'ilike', $like)->orWhere('mobile', 'like', $like)->orWhere('email', 'ilike', $like))->latest('id')->limit(5)->get() as $u) {
            $results[] = ['group' => 'مشتریان', 'label' => $u->name ?: ($u->mobile ?? $u->email), 'hint' => $u->mobile ?? $u->email ?? '',
                'url' => route('filament.admin.resources.customers.edit', $u)];
        }
        foreach (SellRequest::where(fn ($w) => $w->where('code', 'ilike', $like)->orWhere('name', 'ilike', $like)->orWhere('mobile', 'like', $like))->latest('id')->limit(4)->get() as $s) {
            $results[] = ['group' => 'فروش به عیار', 'label' => "{$s->code} · {$s->name}", 'hint' => SellRequest::STATUSES[$s->status] ?? $s->status,
                'url' => route('filament.admin.resources.sell-requests.edit', $s)];
        }
        foreach (Post::where('title', 'ilike', $like)->latest('id')->limit(4)->get() as $p) {
            $results[] = ['group' => 'مجله', 'label' => $p->title, 'hint' => '', 'url' => route('filament.admin.resources.posts.edit', $p)];
        }

        return response()->json(['results' => $results]);
    }
}
