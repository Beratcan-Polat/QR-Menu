<?php

namespace App\Http\Middleware;

use App\Models\TableSession;
use App\Models\TableSessionGuest;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveTableSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $guestToken = $request->cookie('guest_token');
        $tableSessionId = $request->cookie('table_session_id');

        if (! is_string($guestToken) || ! is_numeric($tableSessionId)) {
            return response()->json([
                'message' => 'Aktif masa oturumu bulunamadı. Lütfen masadaki QR kodu okutunuz.',
            ], 403);
        }

        $tableSession = TableSession::query()
            ->active()
            ->with('table.restaurant')
            ->find((int) $tableSessionId);

        if (! $tableSession) {
            return response()->json([
                'message' => 'Masa oturumu kapanmış veya geçersiz.',
            ], 403);
        }

        if ($tableSession->isIdleExpired()) {
            $tableSession->update([
                'status' => 'closed',
                'closed_at' => now(),
            ]);

            return response()->json([
                'message' => 'Masa oturumu uzun süre işlem yapılmadığı için sonlandırılmıştır.',
            ], 403);
        }

        $sessionGuest = TableSessionGuest::query()
            ->where('table_session_id', $tableSession->id)
            ->where('guest_token', $guestToken)
            ->first();

        if (! $sessionGuest) {
            return response()->json([
                'message' => 'Bu masa oturumu için yetkiniz bulunmuyor.',
            ], 403);
        }

        if ($sessionGuest->approval_status === 'pending') {
            return response()->json([
                'message' => 'Masadaki oturum sahibinin (Host) katılım onayını bekliyorsunuz.',
                'approval_status' => 'pending',
            ], 403);
        }

        if ($sessionGuest->approval_status === 'rejected') {
            return response()->json([
                'message' => 'Masaya katılım isteğiniz reddedildi.',
                'approval_status' => 'rejected',
            ], 403);
        }

        if ($sessionGuest->last_seen_at === null || $sessionGuest->last_seen_at->lt(now()->subMinute())) {
            $sessionGuest->forceFill(['last_seen_at' => now()])->save();
            $tableSession->touch();
        }

        $request->attributes->set('tableSession', $tableSession);
        $request->attributes->set('sessionGuest', $sessionGuest);

        return $next($request);
    }
}
