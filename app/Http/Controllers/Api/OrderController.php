<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        // Eager load items to avoid the N+1 query problem
        $orders = Order::with('items')
            ->when($request->query('source'), fn ($q, $source) => $q->where('source', $source))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate((int) $request->query('per_page', 15));

        return response()->json($orders);
    }

    public function show(Order $order): JsonResponse
    {
        return response()->json($order->load('items'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_email' => ['nullable', 'email', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ]);

        $order = DB::transaction(function () use ($validated) {
            $totalAmount = 0;
            $lineItemsData = [];

            foreach ($validated['items'] as $item) {
                // Row-level lock prevents race conditions / overselling
                $product = Product::where('id', $item['product_id'])->lockForUpdate()->firstOrFail();

                if ($product->stock_qty < $item['qty']) {
                    throw ValidationException::withMessages([
                        'items' => ["Insufficient stock for SKU {$product->sku}. Available: {$product->stock_qty}."],
                    ]);
                }

                $product->decrement('stock_qty', $item['qty']);

                $lineTotal = $product->price * $item['qty'];
                $totalAmount += $lineTotal;

                $lineItemsData[] = [
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                    'title' => $product->title,
                    'qty' => $item['qty'],
                    'unit_price' => $product->price,
                ];
            }

            $order = Order::create([
                'source' => 'local',
                'status' => 'pending',
                'customer_email' => $validated['customer_email'] ?? null,
                'total_amount' => round($totalAmount, 2),
                'ordered_at' => now(),
            ]);

            $order->items()->createMany($lineItemsData);

            return $order->load('items');
        });

        return response()->json($order, 201);
    }
}
