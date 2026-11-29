<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CancelStalePendingOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_cancels_stale_pending_orders_and_restores_stock(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10]);
        $customer = User::factory()->customer()->create();

        Sanctum::actingAs($customer);
        $response = $this->postJson('/api/orders', [
            'items' => [['product_id' => $product->id, 'quantity' => 4]],
        ])->assertCreated();

        $order = Order::findOrFail($response->json('data.id'));
        $this->assertSame(6, $product->fresh()->stock_quantity);

        $order->forceFill([
            'created_at' => now()->subMinutes(45),
            'updated_at' => now()->subMinutes(45),
        ])->save();

        $this->artisan('orders:cancel-stale-pending')
            ->expectsOutput('Cancelled 1 stale pending order(s) older than 30 minute(s).')
            ->assertSuccessful();

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertNotNull($order->cancelled_at);
        $this->assertSame(10, $product->fresh()->stock_quantity);
    }

    public function test_command_does_not_cancel_recent_pending_orders(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 8]);
        $order = Order::factory()->for(User::factory()->customer())->withItems([[$product, 2]])->create();

        $product->update(['stock_quantity' => 6]);

        $this->artisan('orders:cancel-stale-pending')->assertSuccessful();

        $this->assertTrue($order->fresh()->isPending());
        $this->assertSame(6, $product->fresh()->stock_quantity);
    }

    public function test_command_does_not_cancel_paid_orders_even_when_old(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $order = Order::factory()
            ->paid()
            ->for(User::factory()->customer())
            ->withItems([[$product, 2]])
            ->create();

        $order->forceFill(['created_at' => now()->subHour()])->save();

        $product->update(['stock_quantity' => 3]);

        $this->artisan('orders:cancel-stale-pending')
            ->expectsOutput('Cancelled 0 stale pending order(s) older than 30 minute(s).')
            ->assertSuccessful();

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_service_can_use_a_custom_minutes_threshold(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 20]);
        $order = Order::factory()->for(User::factory()->customer())->withItems([[$product, 5]])->create();
        $product->update(['stock_quantity' => 15]);

        $order->forceFill(['created_at' => now()->subMinutes(20)])->save();

        $this->artisan('orders:cancel-stale-pending --minutes=15')->assertSuccessful();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(20, $product->fresh()->stock_quantity);
    }

    public function test_command_is_registered_in_the_scheduler(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('orders:cancel-stale-pending')
            ->assertSuccessful();
    }

    public function test_placing_order_then_cancelling_via_command_matches_stock_round_trip(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 7]);
        $customer = User::factory()->customer()->create();

        $order = app(OrderService::class)->placeOrder($customer, [
            ['product_id' => $product->id, 'quantity' => 3],
        ]);

        $this->assertSame(4, $product->fresh()->stock_quantity);

        $order->forceFill(['created_at' => now()->subMinutes(31)])->save();

        app(\App\Services\StaleOrderCancellationService::class)->cancelStalePendingOrders();

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(7, $product->fresh()->stock_quantity);
    }
}