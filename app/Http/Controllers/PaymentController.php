<?php

namespace App\Http\Controllers;

use App\Contracts\PaymentGatewayInterface;
use App\Models\MenuSetting;
use App\Models\Payment;
use App\Services\BillSplitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class PaymentController extends Controller
{
    public function summary(Request $request, BillSplitService $billSplitService): JsonResponse
    {
        $session = $request->attributes->get('tableSession');
        $guest = $request->attributes->get('sessionGuest');

        return response()->json(
            $billSplitService->getSummary($session, $guest->guest_token)
        );
    }

    public function initiate(
        Request $request,
        BillSplitService $billSplitService,
        PaymentGatewayInterface $gateway
    ): JsonResponse {
        $session = $request->attributes->get('tableSession');
        $guest = $request->attributes->get('sessionGuest');

        $validated = $request->validate([
            'split_type' => ['required', 'in:full,equal,by_items'],
            'method' => ['required', 'in:online_card,table_pos,cashier'],
            'split_count' => ['required_if:split_type,equal', 'nullable', 'integer', 'min:2', 'max:50'],
            'items' => ['required_if:split_type,by_items', 'nullable', 'array', 'min:1'],
            'items.*.order_item_id' => ['required_with:items', 'integer', 'exists:order_items,id'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1', 'max:50'],
        ]);

        $payment = $billSplitService->initiatePayment(
            session: $session,
            guestToken: $guest->guest_token,
            splitType: $validated['split_type'],
            method: $validated['method'],
            splitCount: $validated['split_count'] ?? null,
            selectedItems: $validated['items'] ?? []
        );

        $checkout = null;

        if ($payment->method === 'online_card') {
            try {
                $checkout = $gateway->initializeCheckout($payment);
                $payment->update([
                    'provider' => $checkout['provider'] ?? null,
                    'provider_token' => $checkout['token'] ?? null,
                ]);
            } catch (Throwable $exception) {
                $billSplitService->failPayment($payment);
                throw $exception;
            }
        }

        return response()->json([
            'message' => $payment->method === 'online_card'
                ? 'Online ödeme oturumu başlatıldı.'
                : 'Ödeme talebiniz alındı, personel bilgilendirildi.',
            'payment' => $payment->fresh('orderItems'),
            'checkout' => $checkout,
        ], 201);
    }

    public function callback(
        Request $request,
        Payment $payment,
        BillSplitService $billSplitService
    ): JsonResponse {
        $session = $request->attributes->get('tableSession');

        if ($payment->table_session_id !== $session->id) {
            return response()->json([
                'message' => 'Bu ödeme kaydına erişim yetkiniz bulunmuyor.',
            ], 403);
        }

        if ($payment->method !== 'online_card') {
            return response()->json([
                'message' => 'Bu ödeme yöntemi online callback ile işlenemez.',
            ], 422);
        }

        if ($payment->provider !== 'fake_gateway') {
            return response()->json([
                'message' => 'Bu ödeme yalnızca ödeme sağlayıcısı üzerinden doğrulanabilir.',
            ], 403);
        }

        $validated = $request->validate([
            'result' => ['required', 'in:success,failed'],
        ]);

        if ($validated['result'] === 'success') {
            $updatedPayment = $billSplitService->confirmPayment($payment);

            return response()->json([
                'message' => 'Ödemeniz başarıyla tamamlandı!',
                'payment' => $updatedPayment,
                'session_closed' => ! $updatedPayment->tableSession->isOpen(),
            ]);
        }

        $failedPayment = $billSplitService->failPayment($payment);

        return response()->json([
            'message' => 'Ödeme başarısız oldu, kilitli ürünler serbest bırakıldı.',
            'payment' => $failedPayment,
        ], 422);
    }

    public function iyzicoCallback(
        Request $request,
        PaymentGatewayInterface $gateway,
        BillSplitService $billSplitService
    ): View {
        $token = (string) $request->input('token', '');
        $setting = MenuSetting::find(1);

        $payment = $token !== ''
            ? Payment::query()->with('tableSession.table')->where('provider_token', $token)->first()
            : null;

        if (! $payment) {
            return view('menu.payment-result', [
                'success' => false,
                'message' => 'Ödeme kaydı bulunamadı veya oturum süresi dolmuş.',
                'payment' => null,
                'sessionClosed' => false,
                'returnUrl' => route('menu.index'),
                'setting' => $setting,
            ]);
        }

        $tableUuid = $payment->tableSession?->table?->table_uuid;
        $returnUrl = $tableUuid ? route('table.access.show', ['table_uuid' => $tableUuid]) : route('menu.index');

        if ($payment->status === 'paid') {
            return view('menu.payment-result', [
                'success' => true,
                'message' => 'Ödemeniz başarıyla tamamlandı.',
                'payment' => $payment,
                'sessionClosed' => ! $payment->tableSession->isOpen(),
                'returnUrl' => $returnUrl,
                'setting' => $setting,
            ]);
        }

        $prefix = (string) config('services.iyzico.prefix', 'QRMENU');
        $conversationId = "{$prefix}-PAY-{$payment->id}";
        $result = $gateway->retrieveCheckoutResult($token, $conversationId);

        if ($result['status'] === 'success' && $result['paid_price_kurus'] === $payment->amount) {
            $payment->update([
                'provider_payment_id' => $result['payment_id'] ?? null,
            ]);

            $confirmed = $billSplitService->confirmPayment($payment);

            return view('menu.payment-result', [
                'success' => true,
                'message' => 'Ödemeniz başarıyla tamamlandı.',
                'payment' => $confirmed,
                'sessionClosed' => ! $confirmed->tableSession->isOpen(),
                'returnUrl' => $returnUrl,
                'setting' => $setting,
            ]);
        }

        $failed = $billSplitService->failPayment($payment);

        return view('menu.payment-result', [
            'success' => false,
            'message' => $result['error_message'] ?: 'Ödeme tamamlanamadı. Seçili ürünler tekrar ödenebilir duruma getirildi.',
            'payment' => $failed,
            'sessionClosed' => false,
            'returnUrl' => $returnUrl,
            'setting' => $setting,
        ]);
    }
}
