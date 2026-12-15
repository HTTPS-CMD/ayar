<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class PriceSource extends Model
{
    use Audited;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'via_relay' => 'boolean',
            'last_fetched_at' => 'immutable_datetime',
            'last_success_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updated(function (self $source) {
            if ($source->wasChanged(['is_enabled', 'priority', 'stale_after_seconds'])) {
                \App\Pricing\PriceService::republishSoon();
            }
        });
    }

    public function isDue(): bool
    {
        return $this->last_fetched_at === null
            || $this->last_fetched_at->addSeconds($this->interval_seconds)->lte(now()->addSecond());
    }
}
