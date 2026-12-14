<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\WaiterCall;
use Illuminate\Http\JsonResponse;

class WaiterCallController extends Controller
{
    public function updateStatus(Request $request, WaiterCall $waiterCall): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:acknowledged,resolved']
        ]);

        $waiterCall->update([
            'status' => $validated['status'],
            'resolved_at' => $validated['status'] === 'resolved' ? now() : null
        ]);

        return response()->json([
            'message' => 'Çağrı durumu güncellendi.',
            'waiter_call' => $waiterCall->fresh()
        ]);
    }
}
