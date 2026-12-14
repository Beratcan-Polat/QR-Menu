<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Payment;
use Illuminate\Support\Str;
use Override;

class FakePaymentGateway implements PaymentGatewayInterface
{
    #[Override]
    public function initializeCheckout(Payment $payment): array
    {
        return [
            'provider' => 'fake_gateway',
            'token' => 'FAKE-' . strtoupper(Str::random(16)),
            'checkout_url' => url("/api/payments/{$payment->id}/callback"),
            'reference_id' => 'FAKE-' . strtoupper(Str::random(10)),
        ];
    }

    #[Override]
    public function retrieveCheckoutResult(string $token, string $conversationId): array
    {
        return [
            'status' => 'success',
            'payment_id' => 'FAKE-PAY-' . strtoupper(Str::random(8)),
            'paid_price_kurus' => 0,
            'conversation_id' => $conversationId,
            'error_message' => null,
        ];
    }
}
