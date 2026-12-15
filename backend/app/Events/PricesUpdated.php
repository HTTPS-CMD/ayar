<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/** Sent on the public "prices" channel whenever a price changes. */
class PricesUpdated implements ShouldBroadcastNow
{
    public function __construct(public string $updatedAt, public array $quotes) {}

    public function broadcastOn(): Channel
    {
        return new Channel('prices');
    }

    public function broadcastAs(): string
    {
        return 'prices.updated';
    }

    public function broadcastWith(): array
    {
        return ['updated_at' => $this->updatedAt, 'quotes' => $this->quotes];
    }
}
