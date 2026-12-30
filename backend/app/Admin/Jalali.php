<?php

namespace App\Admin;

use DateTimeInterface;
use IntlDateFormatter;

/** Solar Hijri dates for the admin, in Tehran time and Persian digits. */
final class Jalali
{
    public static function format(?DateTimeInterface $at, string $pattern = 'd MMMM y · HH:mm'): ?string
    {
        if (! $at) {
            return null;
        }

        return (new IntlDateFormatter('fa_IR@calendar=persian', IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'Asia/Tehran', IntlDateFormatter::TRADITIONAL, $pattern))
            ->format($at);
    }
}
