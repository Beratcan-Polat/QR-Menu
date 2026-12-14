<?php

namespace App\Contracts;

use App\Models\Payment;

interface PaymentGatewayInterface
{
    public function initializeCheckout(Payment $payment): array;

    public function retrieveCheckoutResult(string $token, string $conversationId): array;
}
