<?php

namespace App\Http\Controllers;

use App\Models\TableSession;
use App\Models\TableSessionGuest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HostApprovalController extends Controller
{
    public function pending(Request $request): JsonResponse
    {
        $session = $request->attributes->get('tableSession');
        $currentGuest = $request->attributes->get('sessionGuest');

        if (! $currentGuest->is_host) {
            return response()->json([
                'message' => 'Bu işlem sadece masa sahibi (Host) tarafından yapılabilir.',
            ], 403);
        }

        $pendingGuests = TableSessionGuest::query()
            ->where('table_session_id', $session->id)
            ->where('approval_status', 'pending')
            ->orderBy('id')
            ->get(['id', 'nickname', 'created_at']);

        return response()->json([
            'pending_guests' => $pendingGuests,
        ]);
    }

    public function decide(Request $request, TableSessionGuest $guest): JsonResponse
    {
        $session = $request->attributes->get('tableSession');
        $currentGuest = $request->attributes->get('sessionGuest');

        if (! $currentGuest->is_host || $guest->table_session_id !== $session->id) {
            return response()->json([
                'message' => 'Bu katılım isteğini yönetme yetkiniz bulunmuyor.',
            ], 403);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
        ]);

        $newStatus = $validated['decision'] === 'approve' ? 'approved' : 'rejected';

        $guest->update([
            'approval_status' => $newStatus,
        ]);

        return response()->json([
            'message' => $newStatus === 'approved'
                ? 'Misafir masaya kabul edildi.'
                : 'Katılım isteği reddedildi.',
            'guest' => $guest->fresh(),
        ]);
    }
}
