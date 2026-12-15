<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use Audited;

    public const STATUSES = [
        'pending_payment' => 'در انتظار پرداخت',
        'paid' => 'پرداخت‌شده',
        'processing' => 'در حال آماده‌سازی',
        'ready' => 'آمادهٔ تحویل',
        'shipped' => 'ارسال‌شده',
        'delivered' => 'تحویل‌شده',
        'cancelled' => 'لغوشده',
        'failed' => 'پرداخت ناموفق',
    ];

    /** Statuses in which stock is held for the order. */
    public const HOLDS_STOCK = ['pending_payment', 'paid', 'processing', 'ready', 'shipped', 'delivered'];

    public const DELIVERY = ['pickup' => 'تحویل حضوری در دفتر بازار حکیم', 'post' => 'ارسال با پست بیمه‌شده'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['total' => 'integer', 'paid_at' => 'immutable_datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    public static function newCode(): string
    {
        do {
            $code = 'AY-'.now()->format('ymd').'-'.random_int(1000, 9999);
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
