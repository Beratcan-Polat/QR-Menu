<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\BillSplitService;
use Illuminate\Http\JsonResponse;


class PaymentController extends Controller
{
    public function confirm(Payment $payment, BillSplitService $billSplitService): JsonResponse
    {
        $confirmedPayment = $billSplitService->confirmPayment($payment);

        return response()->json([
            'message' => 'Ödeme onaylandı.',
            'payment' => $confirmedPayment,
            'session_closed' => ! $confirmedPayment->tableSession->isOpen()
        ]);
    }
}
