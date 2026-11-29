<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->customer(),
            'status' => OrderStatus::Pending,
            'total' => 0,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Cancelled,
            'cancelled_at' => now(),
        ]);
    }

    /**
     * Attach line items for the given products and recalculate the total.
     *
     * @param  array<int, array{0: Product, 1: int}>  $lines  [[product, quantity], ...]
     */
    public function withItems(array $lines): static
    {
        return $this->afterCreating(function (Order $order) use ($lines) {
            foreach ($lines as [$product, $quantity]) {
                OrderItem::factory()->for($order)->forProduct($product, $quantity)->create();
            }

            $order->update(['total' => $order->items()->sum('line_total')]);
        });
    }
}
