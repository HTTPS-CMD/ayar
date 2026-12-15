<?php

namespace App\Shop\Gateway;

use App\Models\Order;
use App\Models\Payment;

interface PaymentGateway
{
    /**
     * Register the payment at the gateway and return the form that sends the customer there.
     * Must store the gateway's transaction id on $payment.
     *
     * @return array{action:string, method:string, inputs:array}
     */
    public function start(Order $order, Payment $payment): array;

    /**
     * Ask the gateway, server to server, whether the payment went through.
     *
     * @return array{reference_id:string, card_pan:?string}
     *
     * @throws PaymentRejected when the gateway clearly says it was not paid
     * @throws \Throwable on anything uncertain (the order is then held for review)
     */
    public function verify(Payment $payment): array;
}
