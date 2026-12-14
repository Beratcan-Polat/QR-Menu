<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\TableSession;
use App\Models\TableSessionGuest;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use App\Events\CartUpdated;

class CartController extends Controller
{
    public function store(Request $request, OrderService $orderService): JsonResponse
    {
        $session = $request->attributes->get('tableSession');

        $guest = $request->attributes->get('sessionGuest');

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'selected_options' => ['nullable', 'array'],
            'selected_options.*' => ['integer'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $product = Product::findOrFail($validated['product_id']);

        if (! $product->is_available) {
            return response()->json([
                'message' => 'Bu ürün şu an tükendiği için sepete eklenemez.'
            ], 422);
        }

        $optionIds = $validated['selected_options'] ?? [];
        $orderService->calculateUnitPriceAndSnapshot($product, $optionIds);

        $cartItem = $session->cartItems()->create([
            'product_id' => $product->id,
            'added_by_guest_token' => $guest->guest_token,
            'quantity' => $validated['quantity'],
            'selected_options' => array_values(array_unique(array_map('intval', $optionIds))),
            'note' => $validated['note'] ?? null
        ]);

        CartUpdated::dispatch($session->id);

        return response()->json([
            'message' => 'Ürün sipariş sepetine eklendi.',
            'cart_item' => $cartItem->load('product'),
        ], 201);
    }


    public function update(Request $request, CartItem $cartItem): JsonResponse
    {
        $session = $request->attributes->get('tableSession');

        if ($cartItem->table_session_id !== $session->id) {
            return response()->json([
                'message' => 'Başka bir masanın sepetine müdahale edemezsiniz.',
            ], 403);
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $cartItem->update([
            'quantity' => $validated['quantity'],
            'note' => array_key_exists('note', $validated) ? $validated['note'] : $cartItem->note,
        ]);

        CartUpdated::dispatch($session->id);

        return response()->json([
            'message' => 'Sepet kalemi güncellendi.',
            'cart_item' => $cartItem->fresh('product'),
        ]);
    }


    public function destroy(Request $request, CartItem $cartItem): JsonResponse
    {
        $session = $request->attributes->get('tableSession');

        if ($cartItem->table_session_id !== $session->id) {
            return response()->json([
                'message' => 'Başka bir masanın sepetinden ürün silemezsiniz.',
            ], 403);
        }

        $cartItem->delete();

        CartUpdated::dispatch($session->id);

        return response()->json([
            'message' => 'Ürün sipariş sepetinden kaldırıldı.',
        ]);
    }
}
