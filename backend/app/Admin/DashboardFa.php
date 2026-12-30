<?php

namespace App\Admin;

use App\Shop\Reports\DashboardReport;

final class DashboardFa
{
    public static function n(string|int|float $v): string
    {
        return DashboardReport::fa($v);
    }
}
