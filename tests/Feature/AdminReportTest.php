<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_access_top_products_report(): void
    {
        Sanctum::actingAs(User::factory()->customer()->create());

        $this->getJson('/api/admin/reports/top-products?from=2026-01-01&to=2026-12-31')
            ->assertForbidden();
    }

    public function test_admin_report_validates_date_range(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/admin/reports/top-products?from=2026-12-01&to=2026-11-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['to']);

        $this->getJson('/api/admin/reports/top-products')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['from', 'to']);
    }

    public function test_admin_gets_top_five_products_by_quantity_sold_in_date_range(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $p1 = Product::factory()->create(['name' => 'Mouse', 'sku' => 'SKU-1']);
        $p2 = Product::factory()->create(['name' => 'Keyboard', 'sku' => 'SKU-2']);
        $p3 = Product::factory()->create(['name' => 'Monitor', 'sku' => 'SKU-3']);
        $p4 = Product::factory()->create(['name' => 'Webcam', 'sku' => 'SKU-4']);
        $p5 = Product::factory()->create(['name' => 'Headset', 'sku' => 'SKU-5']);
        $p6 = Product::factory()->create(['name' => 'Dock', 'sku' => 'SKU-6']);

        $this->seedOrderItem($p1, 50, '2026-06-10');
        $this->seedOrderItem($p2, 40, '2026-06-11');
        $this->seedOrderItem($p3, 30, '2026-06-12');
        $this->seedOrderItem($p4, 20, '2026-06-13');
        $this->seedOrderItem($p5, 10, '2026-06-14');
        $this->seedOrderItem($p6, 5, '2026-06-15');

        // Outside the range — must not be counted.
        $this->seedOrderItem($p6, 100, '2025-12-31');
        $this->seedOrderItem($p1, 100, '2027-01-01');

        // Cancelled order — must not be counted.
        $this->seedOrderItem($p1, 999, '2026-06-16', OrderStatus::Cancelled);

        $response = $this->getJson('/api/admin/reports/top-products?from=2026-06-01&to=2026-06-30')
            ->assertOk()
            ->assertJsonPath('data.from', '2026-06-01')
            ->assertJsonPath('data.to', '2026-06-30')
            ->assertJsonCount(5, 'data.products')
            ->assertJsonPath('data.products.0.product_id', $p1->id)
            ->assertJsonPath('data.products.0.quantity_sold', 50)
            ->assertJsonPath('data.products.4.product_id', $p5->id)
            ->assertJsonPath('data.products.4.quantity_sold', 10);

        $ids = collect($response->json('data.products'))->pluck('product_id')->all();
        $this->assertNotContains($p6->id, $ids);
    }

    public function test_report_aggregates_multiple_lines_for_the_same_product(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $product = Product::factory()->create();
        $this->seedOrderItem($product, 3, '2026-07-01');
        $this->seedOrderItem($product, 7, '2026-07-05');

        $this->getJson('/api/admin/reports/top-products?from=2026-07-01&to=2026-07-31')
            ->assertOk()
            ->assertJsonPath('data.products.0.product_id', $product->id)
            ->assertJsonPath('data.products.0.quantity_sold', 10);
    }

    public function test_report_runs_a_single_aggregate_query(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $product = Product::factory()->create();
        $this->seedOrderItem($product, 2, '2026-08-01');

        DB::enableQueryLog();

        $this->getJson('/api/admin/reports/top-products?from=2026-08-01&to=2026-08-31')->assertOk();

        $queries = collect(DB::getQueryLog())
            ->pluck('query')
            ->filter(fn (string $sql) => str_contains($sql, 'from `order_items`'));

        $this->assertCount(1, $queries);
        $this->assertTrue(
            $queries->first(fn (string $sql) => str_contains($sql, 'sum(`order_items`.`quantity`)'))
                || $queries->first(fn (string $sql) => stripos($sql, 'sum(order_items.quantity)') !== false)
                || $queries->contains(fn (string $sql) => stripos($sql, 'sum(') !== false),
            'Expected a single aggregate SUM query on order_items.'
        );
    }

    private function seedOrderItem(
        Product $product,
        int $quantity,
        string $orderedOn,
        OrderStatus $status = OrderStatus::Pending,
    ): void {
        $order = Order::factory()->create([
            'status' => $status,
            'total' => round((float) $product->price * $quantity, 2),
            'created_at' => $orderedOn,
            'updated_at' => $orderedOn,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'unit_price' => $product->price,
            'quantity' => $quantity,
            'line_total' => round((float) $product->price * $quantity, 2),
        ]);
    }
}