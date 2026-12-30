<?php

namespace App\Filament\Widgets;

use App\Models\Instrument;
use App\Pricing\PriceService;
use App\Pricing\QuotePresenter;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;

/** Every price as the site shows it right now, with where it came from. */
class LiveQuotes extends Widget
{
    protected string $view = 'filament.widgets.live-quotes';

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 2];

    protected static ?int $sort = 1;

    protected static bool $isDiscovered = false;

    protected function getViewData(): array
    {
        $snapshot = Cache::get(PriceService::SNAPSHOT_KEY);

        return [
            'updatedAt' => $snapshot['updated_at'] ?? null,
            'groups' => Instrument::GROUPS,
            'quotes' => $snapshot ? collect(app(QuotePresenter::class)->present($snapshot))->groupBy('group') : collect(),
        ];
    }
}
