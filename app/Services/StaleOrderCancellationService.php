<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Carbon;

class StaleOrderCancellationService
{
    public const DEFAULT_MINUTES = 30;

    /**
     * Cancel pending orders older than the given threshold and put their stock back.
     *
     * @return int Number of orders cancelled
     */
    public function cancelStalePendingOrders(int $minutes = self::DEFAULT_MINUTES): int
    {
        $cutoff = Carbon::now()->subMinutes($minutes);
        $cancelled = 0;

        Order::query()
            ->where('status', OrderStatus::Pending)
            ->where('created_at', '<', $cutoff)
            ->orderBy('id')
            ->chunkById(50, function ($orders) use (&$cancelled) {
                foreach ($orders as $order) {
                    if ($this->cancelOrderIfStillStale($order)) {
                        $cancelled++;
                    }
                }
            });

        return $cancelled;
    }

    private function cancelOrderIfStillStale(Order $order): bool
    {
        $connection = Order::query()->getConnection();

        return $connection->transaction(function () use ($order) {
            /** @var Order|null $locked */
            $locked = Order::query()->lockForUpdate()->find($order->id);

            if (! $locked || ! $locked->isPending()) {
                return false;
            }

            $items = $locked->items()->get();

            $productIds = $items->pluck('product_id')->unique()->sort()->values();

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $item) {
                $product = $products->get($item->product_id);

                if ($product) {
                    $product->increment('stock_quantity', $item->quantity);
                }
            }

            $locked->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            return true;
        });
    }
}