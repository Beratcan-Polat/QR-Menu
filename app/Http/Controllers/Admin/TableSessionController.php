<?php

namespace App\Http\Controllers\Admin;

use App\Events\OrderStatusChanged;
use App\Http\Controllers\Controller;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TableSessionController extends Controller
{
    public function open(RestaurantTable $table): JsonResponse
    {
        if (! $table->is_active) {
            return response()->json([
                'message' => 'Bu masa şu an aktif değil.',
            ], 422);
        }

        $existingSession = $table->activeSession()->first();

        if ($existingSession) {
            return response()->json([
                'message' => 'Bu masa için zaten aktif bir oturum var.',
                'session' => $existingSession,
            ]);
        }

        $pinCode = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        $session = TableSession::create([
            'table_id' => $table->id,
            'pin_code' => $pinCode,
            'status' => 'open',
            'opened_at' => now(),
            'approved_at' => now(),
        ]);

        return response()->json([
            'message' => 'Masa oturumu başarıyla açıldı.',
            'session' => $session,
        ], 201);
    }

    public function approve(TableSession $session): JsonResponse
    {
        if (! $session->isAwaitingApproval()) {
            return response()->json([
                'message' => 'Bu oturum onay bekleme durumunda değil.',
            ], 422);
        }

        $promotedOrders = DB::transaction(function () use ($session) {
            $session->update([
                'status' => 'open',
                'approved_at' => now(),
            ]);

            $orders = $session->orders()
                ->where('status', 'awaiting_approval')
                ->get();

            foreach ($orders as $order) {
                $order->update(['status' => 'pending']);
            }

            return $orders;
        });

        foreach ($promotedOrders as $order) {
            OrderStatusChanged::dispatch($order->fresh('items'));
        }

        return response()->json([
            'message' => 'Masa oturumu onaylandı ve bekleyen siparişler mutfağa iletildi.',
            'session' => $session->fresh(),
        ]);
    }

    public function reject(TableSession $session): JsonResponse
    {
        if (! $session->isAwaitingApproval()) {
            return response()->json([
                'message' => 'Bu oturum onay bekleme durumunda değil.',
            ], 422);
        }

        $cancelledOrders = DB::transaction(function () use ($session) {
            $orders = $session->orders()
                ->where('status', 'awaiting_approval')
                ->get();

            foreach ($orders as $order) {
                $order->update(['status' => 'cancelled']);
            }

            $session->cartItems()->delete();
            $session->update([
                'status' => 'closed',
                'closed_at' => now(),
            ]);

            return $orders;
        });

        foreach ($cancelledOrders as $order) {
            OrderStatusChanged::dispatch($order->fresh('items'));
        }

        return response()->json([
            'message' => 'Oturum ve bekleyen siparişler reddedilerek kapatıldı.',
            'session' => $session->fresh(),
        ]);
    }

    public function close(Request $request, TableSession $session): JsonResponse
    {
        if (! $session->isActive()) {
            return response()->json([
                'message' => 'Bu masa oturumu zaten kapalı.',
            ], 422);
        }

        $ordersTotal = (int) $session->orders()
            ->where('status', '!=', 'cancelled')
            ->sum('total_amount');

        $paidTotal = (int) $session->payments()
            ->where('status', 'paid')
            ->sum('amount');

        $remainingAmount = max(0, $ordersTotal - $paidTotal);

        if ($remainingAmount > 0 && ! $request->boolean('force')) {
            return response()->json([
                'message' => 'Masada ödenmemiş bakiye bulunuyor. Oturum kapatılamadı.',
                'remaining_amount' => $remainingAmount,
            ], 422);
        }

        $session->update([
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        return response()->json([
            'message' => 'Masa oturumu başarıyla kapatıldı.',
            'session' => $session->fresh(),
        ]);
    }
}
