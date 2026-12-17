<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_and_list_products(): void
    {
        $response = $this->postJson('/api/products', [
            'sku' => 'TEST-100',
            'title' => 'Test Mechanical Keyboard',
            'price' => 119.99,
            'stock_qty' => 10,
        ]);

        $response->assertCreated()
            ->assertJsonFragment(['sku' => 'TEST-100']);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonFragment(['sku' => 'TEST-100']);
    }

    public function test_can_filter_low_stock_products(): void
    {
        Product::create(['sku' => 'HIGH-1', 'title' => 'In Stock Item', 'price' => 10.00, 'stock_qty' => 50]);
        Product::create(['sku' => 'LOW-1', 'title' => 'Low Stock Item', 'price' => 15.00, 'stock_qty' => 2]);

        $this->getJson('/api/products?low_stock=true')
            ->assertOk()
            ->assertJsonFragment(['sku' => 'LOW-1'])
            ->assertJsonMissing(['sku' => 'HIGH-1']);
    }

    public function test_product_creation_requires_valid_fields(): void
    {
        $this->postJson('/api/products', [
            'sku' => '',
            'price' => -5,
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['sku', 'title', 'price', 'stock_qty']);
    }
}
