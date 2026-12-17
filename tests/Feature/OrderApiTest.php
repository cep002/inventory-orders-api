<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_order_decrements_product_stock(): void
    {
        $product = Product::create([
            'sku' => 'ORD-100',
            'title' => 'USB-C Hub',
            'price' => 40.00,
            'stock_qty' => 10,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_email' => 'customer@example.com',
            'items' => [
                ['product_id' => $product->id, 'qty' => 3],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('total_amount', '120.00')
            ->assertJsonPath('items.0.qty', 3);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_qty' => 7,
        ]);
    }

    public function test_creating_order_fails_when_stock_is_insufficient(): void
    {
        $product = Product::create([
            'sku' => 'LOW-999',
            'title' => 'Limited Edition Mouse',
            'price' => 75.00,
            'stock_qty' => 1,
        ]);

        $this->postJson('/api/orders', [
            'items' => [
                ['product_id' => $product->id, 'qty' => 5],
            ],
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['items']);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_qty' => 1,
        ]);
    }
}
