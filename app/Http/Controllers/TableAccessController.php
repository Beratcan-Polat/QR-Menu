<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\MenuSetting;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Models\TableSessionGuest;
use App\Services\HaversineDistance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TableAccessController extends Controller
{
    public function show(Request $request, string $tableUuid): JsonResponse|View
    {
        $table = RestaurantTable::query()
            ->where('table_uuid', $tableUuid)
            ->where('is_active', true)
            ->with(['restaurant', 'activeSession'])
            ->firstOrFail();

        $restaurant = $table->restaurant;
        $securityMode = $restaurant?->security_mode ?? 'first_order_approval';
        $activeSession = $table->activeSession;

        if ($activeSession && $activeSession->isIdleExpired()) {
            $activeSession->update([
                'status' => 'closed',
                'closed_at' => now(),
            ]);
            $activeSession = null;
        }

        $guestToken = $request->cookie('guest_token');
        $cookieSessionId = $request->cookie('table_session_id');

        $sessionGuest = null;
        if ($activeSession && is_string($guestToken) && (int) $cookieSessionId === $activeSession->id) {
            $sessionGuest = TableSessionGuest::query()
                ->where('table_session_id', $activeSession->id)
                ->where('guest_token', $guestToken)
                ->first();
        }

        $alreadyVerified = $sessionGuest !== null && $sessionGuest->isApproved();
        $approvalStatus = $sessionGuest?->approval_status;

        if ($request->expectsJson()) {
            return response()->json([
                'table_number' => $table->table_number,
                'security_mode' => $securityMode,
                'has_active_session' => $activeSession !== null,
                'session_status' => $activeSession?->status,
                'verified' => $alreadyVerified,
                'approval_status' => $approvalStatus,
                'is_host' => (bool) ($sessionGuest?->is_host ?? false),
                'table_session_id' => $alreadyVerified ? $activeSession->id : null,
            ]);
        }

        $showMenu = $alreadyVerified || $securityMode !== 'pin_required';

        $categories = $showMenu
            ? Category::query()
                ->where('is_active', true)
                ->whereHas('products')
                ->with(['products' => function ($query) {
                    $query->with('options')->orderBy('name')->orderBy('id');
                }])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
            : collect();

        return view('menu.table', [
            'table' => $table,
            'restaurant' => $restaurant,
            'securityMode' => $securityMode,
            'requireHostApproval' => (bool) ($restaurant?->require_host_approval ?? false),
            'activeSession' => $activeSession,
            'verified' => $alreadyVerified,
            'approvalStatus' => $approvalStatus,
            'isHost' => (bool) ($sessionGuest?->is_host ?? false),
            'trustedWifiMatched' => $restaurant?->matchesTrustedWifiIp($request->ip()) ?? false,
            'categories' => $categories,
            'setting' => MenuSetting::find(1),
        ]);
    }

    public function verify(
        Request $request,
        string $tableUuid,
        HaversineDistance $haversine
    ): JsonResponse {
        $table = RestaurantTable::query()
            ->where('table_uuid', $tableUuid)
            ->where('is_active', true)
            ->with(['restaurant', 'activeSession'])
            ->firstOrFail();

        $restaurant = $table->restaurant;
        $trustedWifiMatched = $restaurant->matchesTrustedWifiIp($request->ip());

        $validated = $request->validate([
            'pin_code' => ['required', 'digits:4'],
            'latitude' => [$trustedWifiMatched ? 'nullable' : 'required', 'numeric', 'between:-90,90'],
            'longitude' => [$trustedWifiMatched ? 'nullable' : 'required', 'numeric', 'between:-180,180'],
            'nickname' => ['nullable', 'string', 'max:50'],
        ]);

        $activeSession = $table->activeSession;

        if (! $activeSession) {
            return response()->json([
                'message' => 'Bu masa için henüz aktif bir oturum bulunmamaktadır.',
            ], 403);
        }

        if (! $trustedWifiMatched) {
            $isInsideRestaurant = $haversine->isWithinRadius(
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                $restaurant->latitude,
                $restaurant->longitude,
                $restaurant->geofence_radius_meters
            );

            if (! $isInsideRestaurant) {
                return response()->json([
                    'message' => 'Sipariş vermek için restoranın içinde olmanız gerekmektedir.',
                ], 403);
            }
        }

        if (! $activeSession->pin_code || ! hash_equals($activeSession->pin_code, $validated['pin_code'])) {
            return response()->json([
                'message' => 'Girilen PIN kodu geçersizdir.',
            ], 422);
        }

        $existingToken = $request->cookie('guest_token');
        $guestToken = (is_string($existingToken) && Str::isUuid($existingToken))
            ? $existingToken
            : (string) Str::uuid();

        $hasAnyGuest = $activeSession->guests()->exists();

        $guest = TableSessionGuest::updateOrCreate(
            [
                'table_session_id' => $activeSession->id,
                'guest_token' => $guestToken,
            ],
            [
                'nickname' => $validated['nickname'] ?? null,
                'is_host' => ! $hasAnyGuest,
                'approval_status' => 'approved',
                'last_seen_at' => now(),
            ]
        );

        return $this->attachSessionCookies(response()->json([
            'message' => 'Masa doğrulandı, hoş geldiniz.',
            'table_number' => $table->table_number,
            'table_session_id' => $activeSession->id,
            'guest_nickname' => $guest->nickname,
            'approval_status' => $guest->approval_status,
            'is_host' => $guest->is_host,
        ]), $guestToken, $activeSession->id);
    }

    public function join(
        Request $request,
        string $tableUuid,
        HaversineDistance $haversine
    ): JsonResponse {
        $table = RestaurantTable::query()
            ->where('table_uuid', $tableUuid)
            ->where('is_active', true)
            ->with('restaurant')
            ->firstOrFail();

        $restaurant = $table->restaurant;

        if ($restaurant->usesPin()) {
            return response()->json([
                'message' => 'Bu işletmede masa oturumuna katılmak için 4 haneli PIN kodu zorunludur.',
            ], 422);
        }

        $trustedWifiMatched = $restaurant->matchesTrustedWifiIp($request->ip());

        $validated = $request->validate([
            'latitude' => [$trustedWifiMatched ? 'nullable' : 'required', 'numeric', 'between:-90,90'],
            'longitude' => [$trustedWifiMatched ? 'nullable' : 'required', 'numeric', 'between:-180,180'],
            'nickname' => ['nullable', 'string', 'max:50'],
        ]);

        if (! $trustedWifiMatched) {
            $isInsideRestaurant = $haversine->isWithinRadius(
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                $restaurant->latitude,
                $restaurant->longitude,
                $restaurant->geofence_radius_meters
            );

            if (! $isInsideRestaurant) {
                return response()->json([
                    'message' => 'Sipariş vermek için restoranın içinde olmanız gerekmektedir.',
                ], 403);
            }
        }

        $existingToken = $request->cookie('guest_token');
        $guestToken = (is_string($existingToken) && Str::isUuid($existingToken))
            ? $existingToken
            : (string) Str::uuid();

        [$session, $guest] = DB::transaction(function () use ($table, $restaurant, $guestToken, $validated): array {
            $session = TableSession::query()
                ->where('table_id', $table->id)
                ->active()
                ->lockForUpdate()
                ->latest('opened_at')
                ->first();

            if ($session && $session->isIdleExpired()) {
                $session->update([
                    'status' => 'closed',
                    'closed_at' => now(),
                ]);
                $session = null;
            }

            if (! $session) {
                $initialStatus = $restaurant->requiresFirstOrderApproval()
                    ? 'awaiting_approval'
                    : 'open';

                $session = TableSession::create([
                    'table_id' => $table->id,
                    'pin_code' => null,
                    'status' => $initialStatus,
                    'opened_at' => now(),
                    'approved_at' => $initialStatus === 'open' ? now() : null,
                ]);
            }

            $existingGuest = TableSessionGuest::query()
                ->where('table_session_id', $session->id)
                ->where('guest_token', $guestToken)
                ->first();

            if ($existingGuest) {
                $existingGuest->update([
                    'nickname' => $validated['nickname'] ?? $existingGuest->nickname,
                    'last_seen_at' => now(),
                ]);

                return [$session, $existingGuest];
            }

            $hasApprovedHost = $session->guests()
                ->where('approval_status', 'approved')
                ->exists();

            $isHost = ! $hasApprovedHost;
            $approvalStatus = ($isHost || ! $restaurant->require_host_approval)
                ? 'approved'
                : 'pending';

            $guest = TableSessionGuest::create([
                'table_session_id' => $session->id,
                'guest_token' => $guestToken,
                'nickname' => $validated['nickname'] ?? null,
                'is_host' => $isHost,
                'approval_status' => $approvalStatus,
                'last_seen_at' => now(),
            ]);

            return [$session, $guest];
        });

        $message = $guest->approval_status === 'pending'
            ? 'Katılım isteğiniz masa sahibine iletildi. Onay bekleniyor.'
            : 'Masa oturumuna katıldınız, hoş geldiniz.';

        return $this->attachSessionCookies(response()->json([
            'message' => $message,
            'table_number' => $table->table_number,
            'table_session_id' => $session->id,
            'session_status' => $session->status,
            'approval_status' => $guest->approval_status,
            'is_host' => $guest->is_host,
        ]), $guestToken, $session->id);
    }

    public function joinStatus(Request $request): JsonResponse
    {
        $guestToken = $request->cookie('guest_token');
        $tableSessionId = $request->cookie('table_session_id');

        if (! is_string($guestToken) || ! is_numeric($tableSessionId)) {
            return response()->json([
                'active' => false,
                'approval_status' => null,
            ]);
        }

        $session = TableSession::query()->active()->find((int) $tableSessionId);

        if (! $session) {
            return response()->json([
                'active' => false,
                'approval_status' => null,
            ]);
        }

        $guest = TableSessionGuest::query()
            ->where('table_session_id', $session->id)
            ->where('guest_token', $guestToken)
            ->first();

        return response()->json([
            'active' => $guest !== null,
            'session_status' => $session->status,
            'approval_status' => $guest?->approval_status,
            'is_host' => (bool) ($guest?->is_host ?? false),
        ]);
    }

    private function attachSessionCookies(JsonResponse $response, string $guestToken, int $sessionId): JsonResponse
    {
        $lifetimeMinutes = 60 * 12;

        return $response
            ->cookie('guest_token', $guestToken, $lifetimeMinutes, '/', null, null, true, false, 'lax')
            ->cookie('table_session_id', (string) $sessionId, $lifetimeMinutes, '/', null, null, true, false, 'lax');
    }
}
