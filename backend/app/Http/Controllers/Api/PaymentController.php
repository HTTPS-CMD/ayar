<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Shop\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The gateway sends the customer's browser here. Verification happens only on the server. */
class PaymentController extends Controller
{
    public function callback(Request $request, CheckoutService $checkout): RedirectResponse
    {
        // Zibal: trackId, success (1/0). Zarinpal: Authority, Status (OK/NOK).
        $transactionId = (string) ($request->input('trackId') ?? $request->input('Authority') ?? '');
        $payment = $transactionId !== '' ? Payment::where('transaction_id', $transactionId)->with('order')->first() : null;
        $front = rtrim(explode(',', (string) config('app.frontend_url'))[0], '/');

        if (! $payment) {
            return redirect()->away("{$front}/checkout/result?status=unknown");
        }

        $ok = match (true) {
            $request->has('success') => (string) $request->input('success') === '1',
            $request->has('Status') => $request->input('Status') === 'OK',
            default => false,
        };
        $order = $checkout->verify($payment, $ok);

        $status = $order->isPaid() ? 'paid' : ($payment->fresh()->status === 'review' ? 'review' : 'failed');

        return redirect()->away("{$front}/checkout/result?order={$order->code}&status={$status}");
    }
}
