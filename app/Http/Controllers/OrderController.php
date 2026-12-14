<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\TableSession;
use App\Models\TableSessionGuest;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;


class OrderController extends Controller
{
    public function store(Request $request, OrderService $orderService): JsonResponse
    {
        $session = $request->attributes->get('tableSession');

        $guest = $request->attributes->get('sessionGuest');

        $order = $orderService->createFromCart($session, $guest->guest_token);

        return response()->json([
            'message' => 'Siparişiniz mutfağa iletildi!',
            'order' => $order,
        ], 201);
    }


     public function cancel(Request $request, Order $order, OrderService $orderService): JsonResponse
    {
        $session = $request->attributes->get('tableSession');

        $cancelledOrder = $orderService->cancel($order, $session);

        return response()->json([
            'message' => 'Sipariş iptal edildi.',
            'order' => $cancelledOrder,
        ]);
    }
}
