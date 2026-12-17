<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $laptop = Product::updateOrCreate(
            ['sku' => 'LAP-1001'],
            ['title' => 'USB-C Laptop Dock', 'price' => 89.99, 'stock_qty' => 25]
        );

        $keyboard = Product::updateOrCreate(
            ['sku' => 'KEY-2002'],
            ['title' => 'Mechanical Keyboard', 'price' => 129.50, 'stock_qty' => 12]
        );

        $cable = Product::updateOrCreate(
            ['sku' => 'CBL-3003'],
            ['title' => 'Braided HDMI Cable (6ft)', 'price' => 14.99, 'stock_qty' => 3] // low stock!
        );

        $mouse = Product::updateOrCreate(
            ['sku' => 'MOU-4004'],
            ['title' => 'Wireless Ergonomic Mouse', 'price' => 45.00, 'stock_qty' => 0] // out of stock!
        );

        if (Order::count() === 0) {
            $order = Order::create([
                'source' => 'local',
                'status' => 'paid',
                'customer_email' => 'buyer@example.com',
                'total_amount' => 104.98,
                'ordered_at' => now(),
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $laptop->id,
                'sku' => $laptop->sku,
                'title' => $laptop->title,
                'qty' => 1,
                'unit_price' => $laptop->price,
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $cable->id,
                'sku' => $cable->sku,
                'title' => $cable->title,
                'qty' => 1,
                'unit_price' => $cable->price,
            ]);
        }
    }
}
