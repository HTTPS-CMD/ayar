<?php

namespace App\Admin;

use App\Models\Order;
use App\Models\SellRequest;
use App\Models\User;
use App\Shop\Reports\DashboardReport;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The bell in the admin topbar: a note to every admin when an order is paid or someone asks to sell to Ayar.
 * Never allowed to break the checkout or the form that triggered it.
 */
final class AdminAlerts
{
    public static function register(): void
    {
        Order::updated(function (Order $order) {
            if ($order->wasChanged('paid_at') && $order->paid_at && ! $order->getOriginal('paid_at')) {
                self::send(
                    Notification::make()->title('سفارش تازه پرداخت شد')
                        ->body("{$order->recipient_name} · ".DashboardReport::fa(number_format($order->total)).' تومان')
                        ->icon('heroicon-o-shopping-bag')->iconColor('success')
                        ->actions([Action::make('open')->label('دیدن سفارش')->url(route('filament.admin.resources.orders.view', $order))->markAsRead()]),
                );
            }
        });

        SellRequest::created(function (SellRequest $request) {
            self::send(
                Notification::make()->title('درخواست تازهٔ فروش به عیار')
                    ->body("{$request->name} · ".DashboardReport::fa(rtrim(rtrim(number_format((float) $request->weight_grams, 1), '0'), '.')).' گرم')
                    ->icon('heroicon-o-hand-raised')->iconColor('warning')
                    ->actions([Action::make('open')->label('پیگیری')->url(route('filament.admin.resources.sell-requests.edit', $request))->markAsRead()]),
            );
        });
    }

    private static function send(Notification $notification): void
    {
        try {
            $admins = User::where('is_admin', true)->get();
            if ($admins->isNotEmpty()) {
                $notification->sendToDatabase($admins);
            }
        } catch (Throwable $e) {
            Log::warning('Admin notification failed: '.$e->getMessage());
        }
    }
}
