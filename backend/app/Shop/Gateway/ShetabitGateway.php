<?php

namespace App\Shop\Gateway;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Shetabit\Multipay\Exceptions\InvalidPaymentException;
use Shetabit\Multipay\Exceptions\PreviouslyVerifiedException;
use Shetabit\Multipay\Invoice;
use Shetabit\Payment\Facade\Payment as Multipay;

/**
 * Zibal, Zarinpal or any other driver of shetabit/payment, chosen by PAYMENT_GATEWAY.
 *
 * verify() throws PaymentRejected only when the gateway clearly says "not paid". Any other error
 * (timeout, odd response) is uncertain: the money may have been taken, so the order is held for review.
 */
class ShetabitGateway implements PaymentGateway
{
    public function start(Order $order, Payment $payment): array
    {
        $invoice = (new Invoice)->amount($order->total)
            ->detail(['description' => "سفارش {$order->code}", 'mobile' => $order->recipient_mobile]);

        $form = Multipay::via($payment->gateway)
            ->purchase($invoice, fn ($driver, $transactionId) => $payment->update(['transaction_id' => (string) $transactionId]))
            ->pay();

        return ['action' => $form->getAction(), 'method' => $form->getMethod(), 'inputs' => $form->getInputs()];
    }

    public function verify(Payment $payment): array
    {
        if ($payment->gateway === 'zibal') {
            return $this->verifyZibal($payment);
        }

        try {
            $receipt = Multipay::via($payment->gateway)->amount($payment->amount)->transactionId($payment->transaction_id)->verify();
        } catch (PreviouslyVerifiedException) {
            return ['reference_id' => $payment->reference_id ?? $payment->transaction_id, 'card_pan' => null];
        } catch (InvalidPaymentException $e) {
            throw new PaymentRejected($e->getMessage(), (int) $e->getCode(), $e);
        }

        return [
            'reference_id' => (string) ($receipt->getReferenceId() ?: $payment->transaction_id),
            'card_pan' => $receipt->getDetail('cardNumber') ?? $receipt->getDetail('card_pan'),
        ];
    }

    /** Zibal directly: the library fails when refNumber is missing (as in Zibal's test mode). */
    private function verifyZibal(Payment $payment): array
    {
        $res = Http::timeout(15)->acceptJson()->post((string) config('payment.drivers.zibal.apiVerificationUrl'), [
            'merchant' => config('payment.drivers.zibal.merchantId'),
            'trackId' => (int) $payment->transaction_id,
        ]);
        $res->throw();   // HTTP error: uncertain

        $result = (int) $res->json('result');
        if ($result === 100 || $result === 201) {   // 201: already verified
            if ($result === 100 && (int) $res->json('amount') !== $payment->amount * 10) {
                throw new \RuntimeException('Zibal verified a different amount: '.$res->json('amount'));
            }

            return [
                'reference_id' => (string) ($res->json('refNumber') ?: $payment->reference_id ?: $payment->transaction_id),
                'card_pan' => $res->json('cardNumber'),
            ];
        }

        throw new PaymentRejected((string) ($res->json('message') ?? "Zibal result {$result}"), $result);
    }
}
