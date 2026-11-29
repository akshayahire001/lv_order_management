<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_placing_an_order_reduces_stock_and_snapshots_prices(): void
    {
        $customer = User::factory()->customer()->create();
        $mouse = Product::factory()->create(['price' => 25.99, 'stock_quantity' => 10]);
        $keyboard = Product::factory()->create(['price' => 89.50, 'stock_quantity' => 5]);
        Sanctum::actingAs($customer);

        $response = $this->postJson('/api/orders', [
            'items' => [
                ['product_id' => $mouse->id, 'quantity' => 3],
                ['product_id' => $keyboard->id, 'quantity' => 2],
            ],
        ]);

        // 3 * 25.99 + 2 * 89.50 = 77.97 + 179.00 = 256.97
        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.total', '256.97')
            ->assertJsonPath('data.user_id', $customer->id)
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.unit_price', '25.99')
            ->assertJsonPath('data.items.0.line_total', '77.97');

        $this->assertSame(7, $mouse->fresh()->stock_quantity);
        $this->assertSame(3, $keyboard->fresh()->stock_quantity);

        // Line prices are a snapshot: changing the product price later must not alter the order.
        $mouse->update(['price' => 99.99]);
        $orderId = $response->json('data.id');
        $this->getJson("/api/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.items.0.unit_price', '25.99')
            ->assertJsonPath('data.total', '256.97');
    }

    public function test_ordering_more_than_available_stock_fails_with_422(): void
    {
        $customer = User::factory()->customer()->create();
        $product = Product::factory()->create(['stock_quantity' => 2]);
        Sanctum::actingAs($customer);

        $this->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.quantity']);

        $this->assertSame(2, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_is_atomic_when_one_item_is_out_of_stock(): void
    {
        $customer = User::factory()->customer()->create();
        $available = Product::factory()->create(['stock_quantity' => 10]);
        $scarce = Product::factory()->create(['stock_quantity' => 1]);
        Sanctum::actingAs($customer);

        $this->postJson('/api/orders', [
            'items' => [
                ['product_id' => $available->id, 'quantity' => 5],
                ['product_id' => $scarce->id, 'quantity' => 2],
            ],
        ])->assertStatus(422);

        $this->assertSame(10, $available->fresh()->stock_quantity);
        $this->assertSame(1, $scarce->fresh()->stock_quantity);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_last_item_can_only_be_bought_once(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 1]);
        $payload = ['items' => [['product_id' => $product->id, 'quantity' => 1]]];

        Sanctum::actingAs(User::factory()->customer()->create());
        $this->postJson('/api/orders', $payload)->assertCreated();

        Sanctum::actingAs(User::factory()->customer()->create());
        $this->postJson('/api/orders', $payload)->assertStatus(422);

        $this->assertSame(0, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_product_rows_are_locked_for_update_while_placing_an_order(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);
        Sanctum::actingAs(User::factory()->customer()->create());

        DB::enableQueryLog();
        $this->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        $lockingQueries = collect(DB::getQueryLog())
            ->pluck('query')
            ->filter(fn (string $sql) => str_contains($sql, 'from `products`') && str_ends_with($sql, 'for update'));

        $this->assertCount(1, $lockingQueries);
    }

    public function test_inactive_or_missing_products_cannot_be_ordered(): void
    {
        $inactive = Product::factory()->inactive()->create();
        $deleted = Product::factory()->create();
        $deleted->delete();
        Sanctum::actingAs(User::factory()->customer()->create());

        $this->postJson('/api/orders', [
            'items' => [
                ['product_id' => $inactive->id, 'quantity' => 1],
                ['product_id' => $deleted->id, 'quantity' => 1],
                ['product_id' => 999999, 'quantity' => 1],
            ],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.product_id', 'items.1.product_id', 'items.2.product_id']);
    }

    public function test_place_order_validates_payload(): void
    {
        $product = Product::factory()->create();
        Sanctum::actingAs(User::factory()->customer()->create());

        $this->postJson('/api/orders', ['items' => []])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items']);

        $this->postJson('/api/orders', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 0],
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.quantity', 'items.0.product_id']);
    }

    public function test_admin_cannot_place_orders(): void
    {
        $product = Product::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertForbidden();
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = User::factory()->customer()->create();
        $order = Order::factory()->for($owner)->withItems([[Product::factory()->create(), 1]])->create();

        Sanctum::actingAs(User::factory()->customer()->create());

        $this->getJson("/api/orders/{$order->id}")
            ->assertForbidden()
            ->assertJsonStructure(['message']);
    }

    public function test_customer_can_view_own_order_and_admin_can_view_any(): void
    {
        $owner = User::factory()->customer()->create();
        $order = Order::factory()->for($owner)->withItems([[Product::factory()->create(), 2]])->create();

        Sanctum::actingAs($owner);
        $this->getJson("/api/orders/{$order->id}")->assertOk()->assertJsonPath('data.id', $order->id);

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson("/api/orders/{$order->id}")->assertOk()->assertJsonCount(1, 'data.items');
    }

    public function test_customer_lists_only_own_orders_while_admin_lists_all(): void
    {
        $customer = User::factory()->customer()->create();
        Order::factory()->count(2)->for($customer)->create();
        Order::factory()->count(3)->create();

        Sanctum::actingAs($customer);
        $this->getJson('/api/orders')->assertOk()->assertJsonPath('meta.total', 2);

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/orders')->assertOk()->assertJsonPath('meta.total', 5);
    }
}
