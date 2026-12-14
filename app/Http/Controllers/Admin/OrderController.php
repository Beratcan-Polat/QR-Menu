<?php

namespace App\Http\Controllers\Admin;

use App\Events\OrderStatusChanged;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        if ($order->status === 'cancelled') {
            return response()->json([
                'message' => 'İptal edilmiş siparişin durumu değiştirilemez.',
            ], 422);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:preparing,ready,served'],
        ]);

        $order->update([
            'status' => $validated['status'],
        ]);

        $updatedOrder = $order->fresh('items');

        OrderStatusChanged::dispatch($updatedOrder);

        return response()->json([
            'message' => 'Sipariş durumu güncellendi.',
            'order' => $updatedOrder,
        ]);
    }
}
