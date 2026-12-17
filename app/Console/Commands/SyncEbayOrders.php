<?php

namespace App\Console\Commands;

use App\Services\EbayFulfillmentService;
use Illuminate\Console\Command;
use Throwable;

class SyncEbayOrders extends Command
{
    protected $signature = 'ebay:sync-orders {--limit=20 : Maximum number of orders to fetch}';
    protected $description = 'Fetch recent orders from the eBay Fulfillment API and sync them locally';

    public function handle(EbayFulfillmentService $service): int
    {
        $this->info('Syncing orders from eBay Fulfillment API...');

        try {
            $result = $service->syncOrders((int) $this->option('limit'));
            $this->info("Done! Fetched: {$result['fetched']}, Synced: {$result['synced']}.");
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
