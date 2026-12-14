<?php

namespace App\Services;

use App\Events\CartUpdated;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\TableSession;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function calculateUnitPriceAndSnapshot(Product $product, array $optionIds = []): array
    {
        $cleanOptionIds = array_values(array_unique(array_map('intval', $optionIds)));

        $options = empty($cleanOptionIds) ? collect() : ProductOption::query()
            ->where('product_id', $product->id)
            ->whereIn('id', $cleanOptionIds)
            ->get();

        if ($options->count() !== count($cleanOptionIds)) {
            throw ValidationException::withMessages([
                'selected_options' => ['Seçilen opsiyonlardan biri bu ürüne ait değil veya geçersiz.'],
            ]);
        }

        $basePrice = $product->priceInKurus();
        $optionsTotal = (int) $options->sum('extra_price');

        $snapshot = $options->map(fn (ProductOption $option): array => [
            'id' => $option->id,
            'group_name' => $option->group_name,
            'name' => $option->name,
            'extra_price' => $option->extra_price,
        ])->values()->all();

        return [
            'unit_price' => $basePrice + $optionsTotal,
            'options_snapshot' => $snapshot,
        ];
    }


    public function createFromCart(TableSession $session, string $guestToken): Order
    {
        $order = DB::transaction(function () use ($session, $guestToken): Order {
            $cartItems = $session->cartItems()
                ->with('product')
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => ['Sipariş sepeti boş olduğu için sipariş oluşturulamadı.'],
                ]);
            }

            $orderItemsData = [];
            $totalAmount = 0;

            foreach ($cartItems as $cartItem) {
                $product = $cartItem->product;

                if (! $product || ! $product->is_available) {
                    throw ValidationException::withMessages([
                        'cart' => [($product?->name ?? 'Bir ürün') . ' şu an tükendiği için sipariş verilemiyor.'],
                    ]);
                }

                $optionIds = is_array($cartItem->selected_options) ? $cartItem->selected_options : [];

                $calculated = $this->calculateUnitPriceAndSnapshot($product, $optionIds);

                $lineTotal = $calculated['unit_price'] * $cartItem->quantity;
                $totalAmount += $lineTotal;

                $orderItemsData[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $calculated['unit_price'],
                    'quantity' => $cartItem->quantity,
                    'paid_quantity' => 0,
                    'selected_options' => $calculated['options_snapshot'],
                ];
            }

            $orderStatus = $session->isAwaitingApproval() ? 'awaiting_approval' : 'pending';

            $order = $session->orders()->create([
                'guest_token' => $guestToken,
                'status' => $orderStatus,
                'total_amount' => $totalAmount,
                'cancellable_until' => now()->addSeconds(45),
            ]);

            $order ->items()->createMany($orderItemsData);

            $session ->cartItems()->delete();

            return $order->load('items');
        });

        CartUpdated::dispatch($session->id);
        OrderStatusChanged::dispatch($order);

        return $order;
    }


    public function cancel(Order $order, TableSession $session): Order
    {
        if ($order->table_session_id !== $session->id) {
            throw new AuthorizationException('Bu siparişi iptal etme yetkiniz bulunmuyor.');
        }

        if (! $order->isCancellable()) {
            throw ValidationException::withMessages([
                'order' => ['Sipariş hazırlanmaya başlandığı veya 45 saniyelik iptal süresi dolduğu için iptal edilemez.']
            ]);
        }

        $order->update([
            'status' => 'cancelled',
        ]);

        $cancelledOrder = $order->fresh('items');

        OrderStatusChanged::dispatch($cancelledOrder);

        return $cancelledOrder;
    }
}