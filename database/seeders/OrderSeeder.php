<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Orders go through OrderService so stock is reduced exactly as in the API.
     */
    public function run(OrderService $orderService): void
    {
        $customers = User::where('role', 'customer')->get();
        $products = Product::active()->where('stock_quantity', '>=', 5)->get();

        foreach ($customers as $customer) {
            foreach (range(1, 3) as $ignored) {
                $items = $products->random(min(3, $products->count()))
                    ->map(fn (Product $product) => [
                        'product_id' => $product->id,
                        'quantity' => random_int(1, 3),
                    ])
                    ->values()
                    ->all();

                $orderService->placeOrder($customer, $items);
            }
        }
    }
}
