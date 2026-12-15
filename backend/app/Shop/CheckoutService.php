<?php

namespace App\Shop;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PriceLock;
use App\Models\PricingSetting;
use App\Models\Product;
use App\Models\User;
use App\Sms\SmsSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Shop\Gateway\PaymentGateway;
use App\Shop\Gateway\PaymentRejected;
use Throwable;

/**
 * 1. lock():        price the cart now and hold those prices for lock.ttl_seconds (default 5 minutes)
 * 2. placeOrder():  check the lock, reserve stock, create the order and start the gateway payment
 * 3. verify():      on the gateway callback, verify server-side; only then is the order paid
 */
class CheckoutService
{
    public function __construct(private ProductPricer $pricer, private SmsSender $sms, private PaymentGateway $gateway) {}

    /** @param list<array{product_id:int, quantity:int}> $lines */
    public function lock(User $user, array $lines): PriceLock
    {
        $products = Product::active()->whereIn('id', array_column($lines, 'product_id'))->get()->keyBy('id');
        $items = [];
        $errors = [];

        foreach ($lines as $i => $line) {
            $p = $products->get($line['product_id']);
            if (! $p) {
                $errors["items.{$i}"] = 'این محصول دیگر فروخته نمی‌شود.';

                continue;
            }
            if ($p->stock < $line['quantity']) {
                $errors["items.{$i}"] = $p->stock > 0 ? "از «{$p->name_fa}» فقط {$p->stock} عدد موجود است." : "«{$p->name_fa}» ناموجود است.";

                continue;
            }
            $price = $this->pricer->price($p);
            if ($price['stale']) {
                $errors["items.{$i}"] = 'قیمت لحظه‌ای در دسترس نیست؛ چند دقیقهٔ دیگر دوباره تلاش کنید.';

                continue;
            }
            $items[] = [
                'product_id' => $p->id,
                'name_fa' => $p->name_fa,
                'slug' => $p->slug,
                'quantity' => (int) $line['quantity'],
                'weight_grams' => $p->weight_grams,
                'purity' => $p->purity,
                'base_slug' => $price['base_slug'],
                'base_rate' => (int) round($price['base_rate']),
                'reference_rate' => $price['reference_rate'] !== null ? (int) round($price['reference_rate']) : null,
                'wage_pct' => $p->wage_pct,
                'fixed_fee' => $p->fixed_fee,
                'unit_price' => $price['price'],
                'line_total' => $price['price'] * (int) $line['quantity'],
            ];
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return PriceLock::create([
            'user_id' => $user->id,
            'items' => $items,
            'total' => array_sum(array_column($items, 'line_total')),
            'expires_at' => now()->addSeconds((int) $this->setting('lock.ttl_seconds', 300)),
        ]);
    }

    /** @return array{order: Order, redirect: array{action:string, method:string, inputs:array}} */
    public function placeOrder(User $user, PriceLock $lock, array $form): array
    {
        if ($lock->user_id !== $user->id) {
            abort(404);
        }
        if (! $lock->isUsable()) {
            throw ValidationException::withMessages(['lock_id' => 'مهلت قیمت تمام شد. قیمت جدید را ببینید.']);
        }
        $this->assertMarketHasNotMoved($lock);

        $order = DB::transaction(function () use ($user, $lock, $form) {
            $products = Product::whereIn('id', array_column($lock->items, 'product_id'))->lockForUpdate()->get()->keyBy('id');
            foreach ($lock->items as $item) {
                $p = $products->get($item['product_id']);
                if (! $p || ! $p->is_active || $p->stock < $item['quantity']) {
                    throw ValidationException::withMessages(['lock_id' => "موجودی «{$item['name_fa']}» کافی نیست."]);
                }
                $p->decrement('stock', $item['quantity']);
            }

            $order = Order::create([
                'code' => Order::newCode(),
                'user_id' => $user->id,
                'price_lock_id' => $lock->id,
                'status' => 'pending_payment',
                'total' => $lock->total,
                'delivery_method' => $form['delivery_method'],
                'recipient_name' => $form['recipient_name'],
                'recipient_mobile' => $form['recipient_mobile'],
                'national_code' => $form['national_code'],
                'address' => $form['address'] ?? null,
                'postal_code' => $form['postal_code'] ?? null,
                'note' => $form['note'] ?? null,
            ]);
            foreach ($lock->items as $item) {
                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'name_fa' => $item['name_fa'],
                    'quantity' => $item['quantity'],
                    'weight_grams' => $item['weight_grams'],
                    'purity' => $item['purity'],
                    'base_slug' => $item['base_slug'],
                    'base_rate' => $item['base_rate'],
                    'reference_999_rate' => $item['reference_rate'],
                    'wage_pct' => $item['wage_pct'],
                    'fixed_fee' => $item['fixed_fee'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                ]);
            }
            $lock->update(['used_at' => now()]);

            // Keep the buyer's details for next time.
            $user->forceFill(array_filter([
                'name' => $user->name ?: $form['recipient_name'],
                'national_code' => $user->national_code ?: $form['national_code'],
            ]))->save();

            return $order;
        });

        return ['order' => $order, 'redirect' => $this->startPayment($order)];
    }

    /** @return array{action:string, method:string, inputs:array} */
    public function startPayment(Order $order): array
    {
        $gateway = (string) config('payment.default');
        $payment = $order->payments()->create(['gateway' => $gateway, 'amount' => $order->total]);

        try {
            return $this->gateway->start($order, $payment);
        } catch (Throwable $e) {
            Log::error("Payment start failed for {$order->code}: {$e->getMessage()}");
            $payment->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500)]);
            $this->fail($order);
            abort(502, 'اتصال به درگاه پرداخت برقرار نشد. مبلغی کم نشده است؛ دوباره تلاش کنید.');
        }
    }

    /**
     * Called from the gateway callback. The order becomes paid only after the gateway confirms it server to server.
     * A clear "not paid" fails the order; an unclear answer holds the payment for review (the money may have been taken).
     */
    public function verify(Payment $payment, bool $gatewaySaysOk): Order
    {
        $order = $payment->order;

        if ($payment->status !== 'pending' || $order->status !== 'pending_payment') {
            return $order;   // already handled, or the order expired: an unverified payment is returned by the gateway
        }
        if (! $gatewaySaysOk) {
            $payment->update(['status' => 'failed', 'error' => 'لغو یا ناموفق در درگاه']);
            $this->fail($order);

            return $order->fresh();
        }

        try {
            ['reference_id' => $reference, 'card_pan' => $card] = $this->gateway->verify($payment);
        } catch (PaymentRejected $e) {
            $payment->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500)]);
            $this->fail($order);

            return $order->fresh();
        } catch (Throwable $e) {
            Log::error("Payment {$payment->id} of {$order->code} could not be verified: {$e->getMessage()}");
            $payment->update(['status' => 'review', 'error' => mb_substr($e->getMessage(), 0, 500)]);
            $this->sms->notifyAdmins('admin_new_order', [$order->code, 'بررسی‌پرداخت']);

            return $order->fresh();
        }

        DB::transaction(function () use ($payment, $order, $reference, $card) {
            $payment->update(['status' => 'paid', 'reference_id' => $reference, 'card_pan' => $card, 'verified_at' => now(), 'error' => null]);
            $order->update(['status' => 'paid', 'paid_at' => now()]);
        });

        try {
            $this->sms->send($order->recipient_mobile, 'order_paid', [$order->code]);
            $this->sms->notifyAdmins('admin_new_order', [$order->code, number_format($order->total)]);
        } catch (Throwable $e) {
            Log::warning("Order SMS failed for {$order->code}: {$e->getMessage()}");
        }

        return $order->fresh();
    }

    /** Admin: ask the gateway again about a payment held for review. */
    public function recheck(Payment $payment): Order
    {
        abort_unless($payment->status === 'review', 409);
        $payment->update(['status' => 'pending']);

        return $this->verify($payment, true);
    }

    /** Mark an unpaid order failed or cancelled and put its stock back. */
    public function fail(Order $order, string $status = 'failed'): void
    {
        DB::transaction(function () use ($order, $status) {
            $fresh = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! in_array($fresh->status, ['pending_payment'], true)) {
                return;
            }
            foreach ($fresh->items as $item) {
                if ($item->product_id) {
                    Product::whereKey($item->product_id)->increment('stock', $item->quantity);
                }
            }
            $fresh->update(['status' => $status]);
        });
    }

    private function assertMarketHasNotMoved(PriceLock $lock): void
    {
        $max = (float) $this->setting('lock.max_move', 0.02);
        foreach ($lock->items as $item) {
            $p = Product::find($item['product_id']);
            $now = $p ? $this->pricer->tryPrice($p) : null;
            if (! $now || abs($now['base_rate'] / $item['base_rate'] - 1) > $max) {
                throw new PriceMovedException('قیمت بازار در این چند دقیقه بیشتر از حد مجاز تغییر کرد. قیمت جدید را ببینید.');
            }
        }
    }

    private function setting(string $key, float $default): float
    {
        return (float) (PricingSetting::where('key', $key)->value('value') ?? $default);
    }
}
