<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellRequest extends Model
{
    use Audited;

    public const FORMS = ['bar' => 'شمش', 'shot' => 'ساچمه', 'scrap' => 'آبشده یا خرده', 'jewelry' => 'زیورآلات', 'other' => 'سایر'];

    public const STATUSES = ['new' => 'جدید', 'contacted' => 'تماس گرفته شد', 'assayed' => 'عیارسنجی شد', 'bought' => 'خریداری شد', 'rejected' => 'انجام نشد'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['weight_grams' => 'float', 'quoted_rate' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function newCode(): string
    {
        do {
            $code = 'SR-'.now()->format('ymd').'-'.random_int(100, 999);
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
