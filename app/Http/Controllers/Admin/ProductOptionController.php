<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\ProductOption;
use Illuminate\Http\RedirectResponse;

class ProductOptionController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'group_name' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:100'],
            'extra_price' => ['nullable', 'numeric', 'min:0', 'max:99999'],
        ], [
            'group_name.required' => 'Opsiyon grubu zorunludur (örn: Ekstralar, Süt Seçimi).',
            'name.required' => 'Opsiyon adı zorunludur.',
            'extra_price.numeric' => 'Ek ücret sayısal bir değer olmalıdır.',
            'extra_price.min' => 'Ek ücret negatif olamaz.',
        ]);

        $extraFiyatKurus = (int) round(((float) ($validated['extra_price'] ?? 0)) * 100);

        $product->options()->create([
            'group_name' => trim($validated['group_name']),
            'name' => trim($validated['name']),
            'extra_price' => $extraFiyatKurus,
        ]);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Ürün opsiyonu eklendi.');
    }

    public function destroy(Product $product, ProductOption $option): RedirectResponse
    {
        if ($option->product_id !== $product->id) {
            abort(404);
        }

        $option->delete();

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Ürün opsiyonu silindi.');
    }
}
