<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PriceLock;
use App\Shop\CheckoutService;
use App\Support\Mobile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $checkout) {}

    /** POST /api/v1/checkout/lock {items:[{product_id, quantity}]} — price the cart and hold it. */
    public function lock(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);
        $lock = $this->checkout->lock($request->user(), $data['items']);

        return response()->json($this->lockJson($lock), 201);
    }

    /** POST /api/v1/checkout/orders — create the order from a lock and start the payment. */
    public function placeOrder(Request $request): JsonResponse
    {
        $request->merge([
            'recipient_mobile' => Mobile::normalize($request->input('recipient_mobile')) ?? $request->input('recipient_mobile'),
            'national_code' => preg_replace('/\D/', '', strtr((string) $request->input('national_code'), ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9'])),
        ]);
        $form = $request->validate([
            'lock_id' => ['required', 'uuid'],
            'delivery_method' => ['required', Rule::in(array_keys(Order::DELIVERY))],
            'recipient_name' => ['required', 'string', 'min:3', 'max:100'],
            'recipient_mobile' => ['required', 'regex:/^09\d{9}$/'],
            'national_code' => ['required', function ($a, $v, $fail) {
                if (! Mobile::validNationalCode($v)) {
                    $fail('کد ملی درست نیست.');
                }
            }],
            'address' => ['required_if:delivery_method,post', 'nullable', 'string', 'max:500'],
            'postal_code' => ['required_if:delivery_method,post', 'nullable', 'digits:10'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'recipient_mobile.regex' => 'شمارهٔ موبایل درست نیست.',
            'address.required_if' => 'برای ارسال پستی، آدرس لازم است.',
            'postal_code.required_if' => 'برای ارسال پستی، کد پستی لازم است.',
            'postal_code.digits' => 'کد پستی ۱۰ رقم است.',
        ]);

        $lock = PriceLock::findOrFail($form['lock_id']);
        $result = $this->checkout->placeOrder($request->user(), $lock, $form);

        return response()->json(['order' => ['code' => $result['order']->code, 'total' => $result['order']->total], 'payment' => $result['redirect']], 201);
    }

    private function lockJson(PriceLock $lock): array
    {
        return [
            'lock_id' => $lock->id,
            'expires_at' => $lock->expires_at->toIso8601String(),
            'seconds_left' => max(0, now()->diffInSeconds($lock->expires_at, false)),
            'total' => $lock->total,
            'items' => array_map(fn ($i) => [
                'product_id' => $i['product_id'], 'slug' => $i['slug'], 'name' => $i['name_fa'], 'quantity' => $i['quantity'],
                'unit_price' => $i['unit_price'], 'line_total' => $i['line_total'], 'base_rate' => $i['base_rate'],
            ], $lock->items),
        ];
    }
}
