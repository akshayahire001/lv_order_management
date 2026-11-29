<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'product_name' => fn (array $attributes) => Product::withTrashed()->find($attributes['product_id'])->name,
            'product_sku' => fn (array $attributes) => Product::withTrashed()->find($attributes['product_id'])->sku,
            'unit_price' => fn (array $attributes) => Product::withTrashed()->find($attributes['product_id'])->price,
            'quantity' => fake()->numberBetween(1, 5),
            'line_total' => fn (array $attributes) => round((float) $attributes['unit_price'] * $attributes['quantity'], 2),
        ];
    }

    public function forProduct(Product $product, int $quantity): static
    {
        return $this->state(fn (array $attributes) => [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'unit_price' => $product->price,
            'quantity' => $quantity,
            'line_total' => round((float) $product->price * $quantity, 2),
        ]);
    }
}
