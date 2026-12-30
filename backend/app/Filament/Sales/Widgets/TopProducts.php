<?php

namespace App\Filament\Sales\Widgets;

use App\Models\OrderItem;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\DB;

class TopProducts extends TableWidget
{
    protected static ?string $heading = 'پرفروش‌ترین محصولات';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            // Aggregated in a subquery, so Filament can sort and page the result like a table.
            ->query(fn () => OrderItem::query()->fromSub(
                DB::table('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->whereIn('orders.status', ['paid', 'processing', 'ready', 'shipped', 'delivered'])
                    ->where('orders.paid_at', '>=', now()->subDays((int) ($this->tableFilters['period']['value'] ?? 30) ?: 30))
                    ->selectRaw('min(order_items.id) as id, order_items.name_fa, sum(order_items.quantity) as qty, sum(order_items.weight_grams * order_items.quantity) as grams, sum(order_items.line_total) as revenue, count(distinct orders.id) as orders_count')
                    ->groupBy('order_items.name_fa'),
                'order_items',
            ))
            ->defaultSort('revenue', 'desc')
            ->filters([
                SelectFilter::make('period')->label('دوره')->default('30')
                    ->options(['7' => '۷ روز', '30' => '۳۰ روز', '90' => '۹۰ روز', '365' => 'یک سال'])
                    ->query(fn ($query) => $query),   // applied inside the subquery above
            ])
            ->columns([
                TextColumn::make('name_fa')->label('محصول'),
                TextColumn::make('qty')->label('تعداد')->numeric()->sortable(),
                TextColumn::make('grams')->label('وزن کل (گرم)')->numeric(1)->sortable(),
                TextColumn::make('orders_count')->label('سفارش')->numeric(),
                TextColumn::make('revenue')->label('فروش (تومان)')->numeric()->sortable(),
            ])
            ->paginated([10]);
    }
}
