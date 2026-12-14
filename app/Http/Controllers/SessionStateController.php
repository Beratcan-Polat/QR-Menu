<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TableSession;
use Illuminate\Http\JsonResponse;

class SessionStateController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $session = $request->attributes->get('tableSession');
        $currentGuest = $request->attributes->get('sessionGuest');

        $guestNicknames = $session->guests()
            ->pluck('nickname', 'guest_token');

        $cartItems = $session->cartItems()
            ->with('product')
            ->orderBy('id')
            ->get()
            ->map(function ($item) use ($guestNicknames) {
                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product?->name,
                    'quantity' => $item->quantity,
                    'selected_options' => $item->selected_options ?? [],
                    'note' => $item->note,
                    'added_by_nickname' => $guestNicknames[$item->added_by_guest_token] ?? 'Misafir',
                ];
            });

        $orders = $session->orders()
            ->with('items')
            ->latest('id')
            ->get();

        $ordersTotal = (int) $orders->where('status', '!=', 'cancelled')->sum('total_amount');
        $paidTotal = (int) $session->payments()->where('status', 'paid')->sum('amount');
        $remainingAmount = max(0, $ordersTotal - $paidTotal);

        $activeWaiterCalls = $session->waiterCalls()
            ->whereIn('status', ['pending', 'acknowledged'])
            ->latest('id')
            ->get();

        $pendingGuests = $currentGuest && $currentGuest->is_host
            ? $session->guests()
                ->where('approval_status', 'pending')
                ->orderBy('id')
                ->get(['id', 'nickname', 'created_at'])
            : collect();

        return response()->json([
            'table_number' => $session->table?->table_number,
            'table_session_id' => $session->id,
            'session_status' => $session->status,
            'is_host' => (bool) ($currentGuest?->is_host ?? false),
            'pending_guests' => $pendingGuests,
            'cart_items' => $cartItems,
            'orders' => $orders,
            'bill' => [
                'orders_total' => $ordersTotal,
                'paid_total' => $paidTotal,
                'remaining_amount' => $remainingAmount,
            ],
            'active_waiter_calls' => $activeWaiterCalls,
        ]);
    }
}
