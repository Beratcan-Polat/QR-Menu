<?php

namespace App\Http\Controllers;

use App\Events\WaiterCallCreated;
use Illuminate\Http\Request;
use App\Models\TableSession;
use App\Models\TableSessionGuest;
use App\Models\WaiterCall;
use Illuminate\Http\JsonResponse;

class WaiterCallController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $session = $request->attributes->get('tableSession');
        $guest = $request->attributes->get('sessionGuest');

        $validated = $request->validate([
            'type' => ['required', 'in:call_waiter,request_bill,request_pos,other'],
            'note' => ['required_if:type,other', 'nullable', 'string', 'max:255'],
        ]);

        $recentPendingCall = WaiterCall::query()
            ->where('table_session_id', $session->id)
            ->where('type', $validated['type'])
            ->pending()
            ->where('created_at', '>=', now()->subSeconds(60))
            ->first();

        if ($recentPendingCall) {
            return response()->json([
                'message' => 'Talebiniz garsona iletildi, lütfen bekleyiniz.',
                'waiter_call' => $recentPendingCall,
            ], 429);
        }

        $waiterCall = WaiterCall::create([
            'table_session_id' => $session->id,
            'table_id' => $session->table_id,
            'guest_token' => $guest->guest_token,
            'type' => $validated['type'],
            'note' => $validated['note'] ?? null,
            'status' => 'pending',
        ]);

        WaiterCallCreated::dispatch($waiterCall);

        return response()->json([
            'message' => 'Talebiniz garsona iletildi.',
            'waiter_call' => $waiterCall,
        ], 201);
    }
}
