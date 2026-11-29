<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ReportService
{
    public const TOP_LIMIT = 5;

    /**
     * Top products by units sold in one aggregate query (join + group + limit, no N+1).
     *
     * Counts line items from non-cancelled orders whose `created_at` falls in the range.
     *
     * @return Collection<int, object{
     *     product_id: int,
     *     product_name: string,
     *     product_sku: string,
     *     quantity_sold: int
     * }>
     */
    public function topProductsByQuantitySold(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return OrderItem::query()
            ->select('order_items.product_id')
            ->selectRaw('products.name as product_name')
            ->selectRaw('products.sku as product_sku')
            ->selectRaw('SUM(order_items.quantity) as quantity_sold')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->where('orders.status', '!=', OrderStatus::Cancelled)
            ->groupBy('order_items.product_id', 'products.name', 'products.sku')
            ->orderByDesc('quantity_sold')
            ->orderBy('order_items.product_id')
            ->limit(self::TOP_LIMIT)
            ->get()
            ->map(fn ($row) => (object) [
                'product_id' => (int) $row->product_id,
                'product_name' => (string) $row->product_name,
                'product_sku' => (string) $row->product_sku,
                'quantity_sold' => (int) $row->quantity_sold,
            ]);
    }
}