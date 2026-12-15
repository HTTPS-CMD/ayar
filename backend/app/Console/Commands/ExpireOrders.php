<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\PricingSetting;
use App\Shop\CheckoutService;
use Illuminate\Console\Command;

/**
 * Cancels orders left unpaid past order.pending_minutes and returns their stock.
 * A payment the customer finishes later is not verified, so the gateway returns the money.
 */
class ExpireOrders extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Cancel unpaid orders past their payment window and release stock';

    public function handle(CheckoutService $checkout): int
    {
        $minutes = (int) (PricingSetting::where('key', 'order.pending_minutes')->value('value') ?: 30);
        $n = 0;
        Order::where('status', 'pending_payment')->where('created_at', '<', now()->subMinutes($minutes))
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', 'review'))   // money may have been taken: an admin decides
            ->each(function (Order $o) use ($checkout, &$n) {
                $checkout->fail($o, 'cancelled');
                $n++;
            });
        $this->info("{$n} orders cancelled.");

        return self::SUCCESS;
    }
}
