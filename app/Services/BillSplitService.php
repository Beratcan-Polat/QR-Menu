<?php

namespace App\Services;

use App\Events\PaymentUpdated;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\TableSession;
use App\Models\WaiterCall;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillSplitService
{
    public function getSummary(TableSession $session, string $guestToken): array
    {
        $ordersTotal = (int) $session->orders()
            ->where('status', '!=', 'cancelled')
            ->sum('total_amount');

        $paidTotal = (int) $session->payments()
            ->where('status', 'paid')
            ->sum('amount');

        $remainingAmount = max(0, $ordersTotal - $paidTotal);

        $items = OrderItem::query()
            ->whereHas('order', function ($query) use ($session) {
                $query->where('table_session_id', $session->id)
                    ->where('status', '!=', 'cancelled');
            })
            ->orderBy('id')
            ->get()
            ->map(function (OrderItem $item) use ($guestToken): array {
                return [
                    'id' => $item->id,
                    'product_name' => $item->product_name,
                    'unit_price' => $item->unit_price,
                    'quantity' => $item->quantity,
                    'paid_quantity' => $item->paid_quantity,
                    'remaining_quantity' => $item->remainingQuantity(),
                    'selected_options' => $item->selected_options ?? [],
                    'is_locked_by_other' => $item->isLockedFor($guestToken),
                    'locked_until' => $item->locked_until,
                ];
            })
            ->values();

        return [
            'orders_total' => $ordersTotal,
            'paid_total' => $paidTotal,
            'remaining_amount' => $remainingAmount,
            'items' => $items,
        ];
    }


    public function initiatePayment(
        TableSession $session,
        string $guestToken,
        string $splitType,
        string $method,
        ?int $splitCount = null,
        array $selectedItems = []
    ): Payment {
        $payment = DB::transaction(function () use (
            $session,
            $guestToken,
            $splitType,
            $method,
            $splitCount,
            $selectedItems
        ): Payment {
            $remainingAmount = $this->calculateRemainingAmount($session);

            if ($remainingAmount <= 0) {
                throw ValidationException::withMessages([
                    'payment' => ['Bu masada ödenecek kalan bakiye bulunmuyor.'],
                ]);
            }

            $amount = 0;
            $pivotRows = [];

            if ($splitType === 'full') {
                $amount = $remainingAmount;
            } elseif ($splitType === 'equal') {
                if ($splitCount === null || $splitCount < 2) {
                    throw ValidationException::withMessages([
                        'split_count' => ['Eşit tutar bölümü için kişi sayısı en az 2 olmalıdır.'],
                    ]);
                }

                $baseShare = intdiv($remainingAmount, $splitCount);
                $remainder = $remainingAmount % $splitCount;
                $amount = $baseShare + $remainder;
            } elseif ($splitType === 'by_items') {
                if (empty($selectedItems)) {
                    throw ValidationException::withMessages([
                        'items' => ['Ürün bazlı ödeme için en az bir ürün seçmelisiniz.'],
                    ]);
                }

                $itemIds = array_column($selectedItems, 'order_item_id');

                $orderItems = OrderItem::query()
                    ->whereIn('id', $itemIds)
                    ->whereHas('order', function ($query) use ($session) {
                        $query->where('table_session_id', $session->id)
                            ->where('status', '!=', 'cancelled');
                    })
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($selectedItems as $selection) {
                    $itemId = (int) $selection['order_item_id'];
                    $qty = (int) $selection['quantity'];

                    $orderItem = $orderItems->get($itemId);

                    if (! $orderItem) {
                        throw ValidationException::withMessages([
                            'items' => ['Seçilen ürün kalemi bu masaya ait değil veya geçersiz.'],
                        ]);
                    }

                    if ($orderItem->isLockedFor($guestToken)) {
                        throw ValidationException::withMessages([
                            'items' => ["{$orderItem->product_name} şu an başka bir ödeme işlemindedir."],
                        ]);
                    }

                    if ($qty < 1 || $qty > $orderItem->remainingQuantity()) {
                        throw ValidationException::withMessages([
                            'items' => ["{$orderItem->product_name} için kalan ödenebilir adet: {$orderItem->remainingQuantity()}."],
                        ]);
                    }

                    $orderItem->update([
                        'locked_until' => now()->addMinutes(5),
                        'locked_by_guest_token' => $guestToken,
                    ]);

                    $lineAmount = $orderItem->unit_price * $qty;
                    $amount += $lineAmount;

                    $pivotRows[$orderItem->id] = [
                        'quantity' => $qty,
                        'amount' => $lineAmount,
                    ];
                }
            }

            $amount = min($amount, $remainingAmount);

            $payment = $session->payments()->create([
                'guest_token' => $guestToken,
                'split_type' => $splitType,
                'method' => $method,
                'amount' => $amount,
                'status' => 'pending',
            ]);

            if (! empty($pivotRows)) {
                $payment->orderItems()->attach($pivotRows);
            }

            if (in_array($method, ['table_pos', 'cashier'], true)) {
                WaiterCall::create([
                    'table_session_id' => $session->id,
                    'table_id' => $session->table_id,
                    'guest_token' => $guestToken,
                    'type' => $method === 'table_pos' ? 'request_pos' : 'request_bill',
                    'note' => 'Ödeme tutarı: ' . number_format($amount / 100, 2, ',', '.') . ' TL',
                    'status' => 'pending',
                ]);
            }

            return $payment->load('orderItems');
        });

        PaymentUpdated::dispatch($payment);

        return $payment;
    }


    public function confirmPayment(Payment $payment): Payment
    {
        $confirmedPayment = DB::transaction(function () use ($payment): Payment {
            $lockedPayment = Payment::query()
                ->with(['tableSession', 'orderItems'])
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($lockedPayment->status === 'paid') {
                return $lockedPayment;
            }

            if ($lockedPayment->status !== 'pending') {
                throw ValidationException::withMessages([
                    'payment' => ['Sadece bekleyen (pending) ödemeler onaylanabilir.'],
                ]);
            }

            $lockedPayment->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            foreach ($lockedPayment->orderItems as $orderItem) {
                $paidQty = (int) $orderItem->pivot->quantity;

                $orderItem->update([
                    'paid_quantity' => min($orderItem->quantity, $orderItem->paid_quantity + $paidQty),
                    'locked_until' => null,
                    'locked_by_guest_token' => null,
                ]);
            }

            $session = $lockedPayment->tableSession;
            if ($session->isOpen() && $this->calculateRemainingAmount($session) <= 0) {
                $session->update([
                    'status' => 'closed',
                    'closed_at' => now(),
                ]);
            }

            return $lockedPayment->fresh(['tableSession', 'orderItems']);
        });

        PaymentUpdated::dispatch($confirmedPayment);

        return $confirmedPayment;
    }


    public function failPayment(Payment $payment): Payment
    {
        $failedPayment = DB::transaction(function () use ($payment): Payment {
            $lockedPayment = Payment::query()
                ->with('orderItems')
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($lockedPayment->status !== 'pending') {
                return $lockedPayment;
            }

            $lockedPayment->update([
                'status' => 'failed',
            ]);

            foreach ($lockedPayment->orderItems as $orderItem) {
                if ($orderItem->locked_by_guest_token === $lockedPayment->guest_token) {
                    $orderItem->update([
                        'locked_until' => null,
                        'locked_by_guest_token' => null,
                    ]);
                }
            }

            return $lockedPayment->fresh('orderItems');
        });

        PaymentUpdated::dispatch($failedPayment);

        return $failedPayment;
    }


    public function calculateRemainingAmount(TableSession $session): int
    {
        $ordersTotal = (int) $session->orders()
            ->where('status', '!=', 'cancelled')
            ->sum('total_amount');

        $paidTotal = (int) $session->payments()
            ->where('status', 'paid')
            ->sum('amount');

        return max(0, $ordersTotal - $paidTotal);
    }
}