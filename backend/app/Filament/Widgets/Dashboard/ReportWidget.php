<?php

namespace App\Filament\Widgets\Dashboard;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Log;
use Throwable;

/** A dashboard card drawn by its own Blade view. A failure shows an error card instead of breaking the page. */
abstract class ReportWidget extends Widget
{
    use HasSkeleton;
    use InteractsWithPageFilters;

    protected static bool $isDiscovered = false;

    abstract protected function data(): array;

    protected function getViewData(): array
    {
        try {
            return ['failed' => false, ...$this->data()];
        } catch (Throwable $e) {
            Log::warning('Dashboard widget '.static::class.' failed: '.$e->getMessage());

            return ['failed' => true];
        }
    }
}
