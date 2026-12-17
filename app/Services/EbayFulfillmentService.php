<?php

namespace App\Services;

use App\Models\IntegrationToken;
use App\Models\Order;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class EbayFulfillmentService
{
    public function getValidAccessToken(): string
    {
        $token = IntegrationToken::where('provider', 'ebay')->first();

        if (! $token) {
            throw new RuntimeException('No eBay integration token found in integration_tokens table.');
        }

        if (! $token->isExpired()) {
            return $token->access_token;
        }

        if (! $token->refresh_token) {
            throw new RuntimeException('eBay access token expired and no refresh_token is stored.');
        }

        $clientId = config('ebay.client_id');
        $clientSecret = config('ebay.client_secret');
        $baseUrl = config('ebay.base_url');

        $response = Http::withBasicAuth($clientId, $clientSecret)
            ->asForm()
            ->post("{$baseUrl}/identity/v1/oauth2/token", [
                'grant_type' => 'refresh_token',
                'refresh_token' => $token->refresh_token,
                'scope' => 'https://api.ebay.com/oauth/api_scope/sell.fulfillment.readonly',
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Failed to refresh eBay OAuth token: ' . $response->body());
        }

        $data = $response->json();

        $token->update([
            'access_token' => $data['access_token'],
            'expires_at' => now()->addSeconds((int) ($data['expires_in'] ?? 7200)),
        ]);

        return $token->access_token;
    }

    /**
     * Fetch orders from eBay Fulfillment API and upsert them locally.
     */
    public function syncOrders(int $limit = 20): array
    {
        $accessToken = $this->getValidAccessToken();
        $baseUrl = config('ebay.base_url');

        $response = Http::withToken($accessToken)
            ->get("{$baseUrl}/sell/fulfillment/v1/order", [
                'limit' => $limit,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('eBay Fulfillment API error: ' . $response->body());
        }

        $ebayOrders = $response->json('orders', []);
        $syncedCount = 0;

        foreach ($ebayOrders as $payload) {
            $this->upsertOrder($payload);
            $syncedCount++;
        }

        return [
            'fetched' => count($ebayOrders),
            'synced' => $syncedCount,
        ];
    }

    /**
     * Idempotently store/update a single eBay order and its line items.
     */
    public function upsertOrder(array $payload): Order
    {
        return DB::transaction(function () use ($payload) {
            $externalId = $payload['orderId'];
            $status = $this->mapStatus($payload['orderFulfillmentStatus'] ?? 'NOT_STARTED');

            $order = Order::updateOrCreate(
                ['external_order_id' => $externalId],
                [
                    'source' => 'ebay',
                    'status' => $status,
                    'customer_email' => data_get($payload, 'buyer.buyerRegistrationAddress.email'),
                    'total_amount' => (float) data_get($payload, 'pricingSummary.total.value', 0),
                    'ordered_at' => isset($payload['creationDate'])
                        ? Carbon::parse($payload['creationDate'])
                        : now(),
                ]
            );

            // Replace line items cleanly on re-sync so counts stay accurate
            $order->items()->delete();

            foreach ($payload['lineItems'] ?? [] as $line) {
                $sku = $line['sku'] ?? ('EBAY-' . ($line['lineItemId'] ?? uniqid()));
                $product = Product::where('sku', $sku)->first();

                $order->items()->create([
                    'product_id' => $product?->id,
                    'sku' => $sku,
                    'title' => $line['title'] ?? 'eBay Item',
                    'qty' => (int) ($line['quantity'] ?? 1),
                    'unit_price' => (float) data_get($line, 'lineItemCost.value', 0),
                ]);
            }

            return $order->load('items');
        });
    }

    private function mapStatus(string $ebayStatus): string
    {
        return match (strtoupper($ebayStatus)) {
            'FULFILLED' => 'shipped',
            'IN_PROGRESS' => 'paid',
            'CANCELLED' => 'cancelled',
            default => 'pending',
        };
    }
}
