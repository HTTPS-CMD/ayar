<?php

namespace App\Filament\Resources\PriceSourceResource\Pages;

use App\Filament\Resources\PriceSourceResource;
use Filament\Resources\Pages\EditRecord;

class EditPriceSource extends EditRecord
{
    protected static string $resource = PriceSourceResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
