<?php

namespace App\Filament\Resources\PriceOverrideResource\Pages;

use App\Filament\Resources\PriceOverrideResource;
use Filament\Resources\Pages\ListRecords;

class ListPriceOverrides extends ListRecords
{
    protected static string $resource = PriceOverrideResource::class;

    protected function getHeaderActions(): array
    {
        return [\Filament\Actions\CreateAction::make()];
    }
}
