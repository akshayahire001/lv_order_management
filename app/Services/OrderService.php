<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Jobs\SendOrderConfirmationEmail;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public const DEFAULT_PER_PAGE = 15;

    /**
     * Retries the whole transaction if MySQL picks it as a deadlock victim.
     */
    private const TRANSACTION_ATTEMPTS = 3;

    public function paginateFor(User $user, int $perPage = self::DEFAULT_PER_PAGE): LengthAwarePaginator
    {
        return Order::query()
            ->with('items')
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Places an order atomically.
     *
     * Product rows are locked with SELECT ... FOR UPDATE, so two concurrent orders
     * for the same product are serialised: the second waits for the first to commit
     * and then sees the reduced stock. Rows are locked in ascending id order so two
     * orders sharing several products cannot deadlock each other.
     *
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     *
     * @throws ValidationException when a product is unavailable or stock is insufficient (422)
     */
    public function placeOrder(User $user, array $items): Order
    {
        $order = DB::transaction(function () use ($user, $items) {
            $products = $this->lockProducts(array_column($items, 'product_id'));

            $lines = [];
            $totalCents = 0;
            $errors = [];

            foreach ($items as $index => $item) {
                /** @var Product|null $product */
                $product = $products->get($item['product_id']);
                $quantity = (int) $item['quantity'];

                if (! $product || ! $product->isActive()) {
                    $errors["items.$index.product_id"] = ['The selected product is not available.'];

                    continue;
                }

                if ($product->stock_quantity < $quantity) {
                    $errors["items.$index.quantity"] = [
                        "Insufficient stock for {$product->sku}. Available: {$product->stock_quantity}.",
                    ];

                    continue;
                }

                $unitCents = $this->toCents($product->price);
                $lineCents = $unitCents * $quantity;
                $totalCents += $lineCents;

                $lines[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $this->fromCents($unitCents),
                    'line_total' => $this->fromCents($lineCents),
                ];
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $order = $user->orders()->create([
                'status' => OrderStatus::Pending,
                'total' => $this->fromCents($totalCents),
            ]);

            foreach ($lines as $line) {
                $line['product']->decrement('stock_quantity', $line['quantity']);

                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'product_sku' => $line['product']->sku,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ]);
            }

            return $order->load('items');
        }, self::TRANSACTION_ATTEMPTS);

        // Dispatched only after the transaction has committed, so a worker can never
        // pick up the job before the order exists, and a rolled-back order sends nothing.
        SendOrderConfirmationEmail::dispatch($order);

        return $order;
    }

    /**
     * @param  array<int, int>  $productIds
     * @return Collection<int, Product>
     */
    private function lockProducts(array $productIds): Collection
    {
        $ids = array_unique(array_map('intval', $productIds));
        sort($ids);

        return Product::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    /**
     * Money is calculated in integer cents to avoid floating-point rounding errors.
     */
    private function toCents(string|float|int $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
