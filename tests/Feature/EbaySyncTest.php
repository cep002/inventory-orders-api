<?php

namespace Tests\Feature;

use App\Models\IntegrationToken;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EbaySyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_ebay_sync_refreshes_expired_token_and_is_idempotent(): void
    {
        config([
            'ebay.environment' => 'sandbox',
            'ebay.client_id' => 'fake-client-id',
            'ebay.client_secret' => 'fake-client-secret',
            'ebay.base_url' => 'https://api.sandbox.ebay.com',
        ]);

        IntegrationToken::create([
            'provider' => 'ebay',
            'access_token' => 'expired-access-token',
            'refresh_token' => 'valid-refresh-token',
            'expires_at' => now()->subMinutes(10),
        ]);

        Product::create([
            'sku' => 'LAP-1001',
            'title' => 'USB-C Laptop Dock',
            'price' => 89.99,
            'stock_qty' => 25,
        ]);

        Http::fake([
            'https://api.sandbox.ebay.com/identity/v1/oauth2/token' => Http::response([
                'access_token' => 'fresh-access-token',
                'expires_in' => 7200,
            ], 200),
            'https://api.sandbox.ebay.com/sell/fulfillment/v1/order*' => Http::response([
                'orders' => [
                    [
                        'orderId' => '12-34567-89012',
                        'orderFulfillmentStatus' => 'IN_PROGRESS',
                        'creationDate' => '2026-12-17T12:00:00.000Z',
                        'buyer' => [
                            'buyerRegistrationAddress' => [
                                'email' => 'ebay-buyer@example.com',
                            ],
                        ],
                        'pricingSummary' => [
                            'total' => ['value' => '89.99'],
                        ],
                        'lineItems' => [
                            [
                                'lineItemId' => '10001',
                                'sku' => 'LAP-1001',
                                'title' => 'USB-C Laptop Dock',
                                'quantity' => 1,
                                'lineItemCost' => ['value' => '89.99'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        // Run sync TWICE to prove idempotency
        $this->postJson('/api/integrations/ebay/sync')
            ->assertOk()
            ->assertJsonPath('data.synced', 1);

        $this->postJson('/api/integrations/ebay/sync')
            ->assertOk()
            ->assertJsonPath('data.synced', 1);

        $this->assertEquals(1, Order::where('external_order_id', '12-34567-89012')->count());
        $this->assertDatabaseHas('orders', [
            'external_order_id' => '12-34567-89012',
            'source' => 'ebay',
            'status' => 'paid',
        ]);
    }
}
