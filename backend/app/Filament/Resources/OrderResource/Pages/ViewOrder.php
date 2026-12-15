<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            OrderResource::recheckAction(),
            OrderResource::statusAction(),
            \Filament\Actions\Action::make('invoice')->label('فاکتور')->visible(fn () => $this->record->isPaid())
                ->url(fn () => route('admin.invoice', $this->record), shouldOpenInNewTab: true),
        ];
    }
}
