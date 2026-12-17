<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\EbayFulfillmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class EbaySyncController extends Controller
{
    public function sync(Request $request, EbayFulfillmentService $service): JsonResponse
    {
        $limit = (int) $request->query('limit', 20);

        try {
            $result = $service->syncOrders($limit);
            return response()->json([
                'message' => 'eBay orders synced successfully.',
                'data' => $result,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'eBay sync failed.',
                'error' => $e->getMessage(),
            ], 502);
        }
    }
}
