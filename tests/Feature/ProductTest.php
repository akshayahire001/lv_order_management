<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        return $admin;
    }

    private function actingAsCustomer(): User
    {
        $customer = User::factory()->customer()->create();
        Sanctum::actingAs($customer);

        return $customer;
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Gaming Monitor',
            'sku' => 'SKU-MON-001',
            'price' => 199.99,
            'stock_quantity' => 15,
            'status' => 'active',
        ], $overrides);
    }

    public function test_guest_cannot_list_products(): void
    {
        $this->getJson('/api/products')->assertUnauthorized();
    }

    public function test_admin_can_create_product(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/products', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('data.sku', 'SKU-MON-001')
            ->assertJsonPath('data.price', '199.99')
            ->assertJsonPath('data.stock_quantity', 15)
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('products', ['sku' => 'SKU-MON-001']);
    }

    public function test_create_product_validates_input(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/products', [
            'name' => '',
            'price' => -5,
            'stock_quantity' => -1,
            'status' => 'unknown',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'sku', 'price', 'stock_quantity', 'status']);
    }

    public function test_sku_must_be_unique_including_soft_deleted_products(): void
    {
        $this->actingAsAdmin();
        Product::factory()->create(['sku' => 'SKU-DUP'])->delete();

        $this->postJson('/api/products', $this->validPayload(['sku' => 'SKU-DUP']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sku']);
    }

    public function test_admin_can_update_product(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create(['sku' => 'SKU-OLD']);

        $this->patchJson("/api/products/{$product->id}", [
            'price' => 10.5,
            'status' => 'inactive',
            'sku' => 'SKU-OLD',
        ])
            ->assertOk()
            ->assertJsonPath('data.price', '10.50')
            ->assertJsonPath('data.status', 'inactive');
    }

    public function test_admin_can_soft_delete_product(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create();

        $this->deleteJson("/api/products/{$product->id}")->assertNoContent();

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->getJson("/api/products/{$product->id}")->assertNotFound();
    }

    public function test_admin_sees_all_products_and_can_filter_by_status(): void
    {
        $this->actingAsAdmin();
        Product::factory()->count(2)->create();
        Product::factory()->count(3)->inactive()->create();

        $this->getJson('/api/products')->assertOk()->assertJsonPath('meta.total', 5);
        $this->getJson('/api/products?status=inactive')->assertOk()->assertJsonPath('meta.total', 3);
    }

    public function test_customer_cannot_create_update_or_delete_products(): void
    {
        $this->actingAsCustomer();
        $product = Product::factory()->create();

        $this->postJson('/api/products', $this->validPayload())->assertForbidden();
        $this->patchJson("/api/products/{$product->id}", ['price' => 1])->assertForbidden();
        $this->deleteJson("/api/products/{$product->id}")->assertForbidden();

        $this->assertNotSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_customer_lists_only_active_products_even_with_status_filter(): void
    {
        $this->actingAsCustomer();
        Product::factory()->count(2)->create();
        Product::factory()->count(3)->inactive()->create();

        $this->getJson('/api/products?status=inactive')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonMissing(['status' => 'inactive']);
    }

    public function test_customer_cannot_view_inactive_product(): void
    {
        $this->actingAsCustomer();
        $product = Product::factory()->inactive()->create();

        $this->getJson("/api/products/{$product->id}")->assertNotFound();
    }

    public function test_customer_can_search_by_name_or_sku(): void
    {
        $this->actingAsCustomer();
        Product::factory()->create(['name' => 'Wireless Mouse', 'sku' => 'SKU-A1']);
        Product::factory()->create(['name' => 'Keyboard', 'sku' => 'MOUSEPAD-01']);
        Product::factory()->create(['name' => 'Monitor', 'sku' => 'SKU-B2']);
        Product::factory()->inactive()->create(['name' => 'Old Mouse', 'sku' => 'SKU-C3']);

        $this->getJson('/api/products?search=mouse')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/products?search=SKU-B2')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Monitor');
    }

    public function test_product_listing_is_paginated(): void
    {
        $this->actingAsCustomer();
        Product::factory()->count(25)->create();

        $this->getJson('/api/products?per_page=10&page=2')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 25)
            ->assertJsonStructure(['data', 'links', 'meta']);
    }
}
