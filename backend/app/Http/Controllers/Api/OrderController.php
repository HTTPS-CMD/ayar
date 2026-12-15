<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Shop\InvoicePdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orders = $request->user()->orders()->withCount('items')->latest()->limit(100)->get()
            ->map(fn (Order $o) => [
                'code' => $o->code, 'status' => $o->status, 'status_label' => Order::STATUSES[$o->status] ?? $o->status,
                'total' => $o->total, 'items_count' => $o->items_count, 'created_at' => $o->created_at->toIso8601String(),
                'paid' => $o->isPaid(),
            ]);

        return response()->json(['orders' => $orders]);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $order->load('items', 'latestPayment');

        return response()->json([
            'code' => $order->code,
            'status' => $order->status,
            'status_label' => Order::STATUSES[$order->status] ?? $order->status,
            'total' => $order->total,
            'paid' => $order->isPaid(),
            'paid_at' => $order->paid_at?->toIso8601String(),
            'created_at' => $order->created_at->toIso8601String(),
            'delivery_method' => $order->delivery_method,
            'delivery_label' => Order::DELIVERY[$order->delivery_method] ?? $order->delivery_method,
            'recipient_name' => $order->recipient_name,
            'recipient_mobile' => $order->recipient_mobile,
            'address' => $order->address,
            'postal_code' => $order->postal_code,
            'reference_id' => $order->latestPayment?->status === 'paid' ? $order->latestPayment->reference_id : null,
            'items' => $order->items->map(fn ($i) => [
                'name' => $i->name_fa, 'quantity' => $i->quantity, 'weight_grams' => $i->weight_grams, 'purity' => $i->purity,
                'base_rate' => $i->base_rate, 'reference_999_rate' => $i->reference_999_rate, 'wage_pct' => $i->wage_pct,
                'unit_price' => $i->unit_price, 'line_total' => $i->line_total,
            ]),
        ]);
    }

    public function invoice(Request $request, Order $order, InvoicePdf $pdf): Response
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        abort_unless($order->isPaid(), 403, 'فاکتور بعد از پرداخت صادر می‌شود.');

        return response($pdf->render($order), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"ayar-{$order->code}.pdf\"",
        ]);
    }
}
