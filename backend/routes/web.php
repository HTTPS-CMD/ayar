<?php

use App\Models\Order;
use App\Shop\InvoicePdf;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect(config('app.frontend_url')));

// Invoice for admins (customers use /api/v1/orders/{code}/invoice).
Route::get('/admin/orders/{order}/invoice', function (Order $order, InvoicePdf $pdf) {
    abort_unless(auth()->user()?->is_admin && $order->isPaid(), 403);

    return response($pdf->render($order), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "inline; filename=\"ayar-{$order->code}.pdf\""]);
})->middleware(['web', 'auth'])->name('admin.invoice');
