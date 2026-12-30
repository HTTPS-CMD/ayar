<?php

namespace App\Filament\Resources\SellRequestResource\Pages;

use App\Filament\Resources\SellRequestResource;
use Filament\Resources\Pages\EditRecord;

class EditSellRequest extends EditRecord
{
    protected static string $resource = SellRequestResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
