<?php

namespace App\Filament\Widgets\Dashboard;

use App\Shop\Reports\DashboardReport;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;

/** Shimmering skeleton while a widget loads, and the dashboard filters as a report. */
trait HasSkeleton
{
    protected int $skeletonLines = 4;

    public function getLoadingPlaceholder(): View|Htmlable|null
    {
        return view('components.admin.skeleton', ['lines' => $this->skeletonLines]);
    }

    public function getPlaceholderHeight(): ?string
    {
        return $this->placeholderHeight ?? '18rem';
    }

    protected function report(): DashboardReport
    {
        return new DashboardReport($this->pageFilters ?? []);
    }
}
