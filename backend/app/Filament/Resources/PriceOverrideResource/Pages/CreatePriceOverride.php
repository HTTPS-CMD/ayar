<?php

namespace App\Filament\Resources\PriceOverrideResource\Pages;

use App\Filament\Resources\PriceOverrideResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePriceOverride extends CreateRecord
{
    protected static string $resource = PriceOverrideResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
