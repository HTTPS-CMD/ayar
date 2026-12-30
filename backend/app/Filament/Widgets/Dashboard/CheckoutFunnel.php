<?php

namespace App\Filament\Widgets\Dashboard;



class CheckoutFunnel extends ReportWidget
{
    protected string $view = 'filament.widgets.dashboard.funnel';

    protected int|string|array $columnSpan = 1;

    protected int $skeletonLines = 4;

    protected function data(): array
    {
        $f = $this->report()->funnel();
        $steps = [
            ['label' => 'سفارش ثبت شد', 'n' => $f['placed']],
            ['label' => 'به درگاه رفت', 'n' => $f['to_gateway']],
            ['label' => 'پرداخت شد', 'n' => $f['paid']],
            ['label' => 'تحویل شد', 'n' => $f['delivered']],
        ];

        return ['steps' => $steps, 'top' => max($f['placed'], 1), 'rate' => $f['placed'] ? $f['paid'] / $f['placed'] : null];
    }
}
