<?php

namespace App\Filament\Resources\PriceOverrideResource\Pages;

use App\Filament\Resources\PriceOverrideResource;
use Filament\Resources\Pages\EditRecord;

class EditPriceOverride extends EditRecord
{
    protected static string $resource = PriceOverrideResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
