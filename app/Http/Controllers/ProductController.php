<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Http\Requests\StoreProductRequest;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProductController extends Controller
{

    public function index()
    {
        $products = Product::query()->with('category')->orderByDesc('id')->paginate(10);

        return view('admin.products.index', compact('products'));
    }


    public function create()
    {
        $categories = Category::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.products.create', compact('categories'));
    }


    public function store(StoreProductRequest $request)
    {
        $validated = $request->validated();
        $rawOptions = $validated['options'] ?? [];
        unset($validated['image'], $validated['remove_image'], $validated['options']);
        $validated['is_available'] = $request->boolean('is_available');
        $validated['tags'] = array_values(array_unique($validated['tags'] ?? []));
        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');

            if (! $imagePath) {
                throw ValidationException::withMessages(['image' => 'Fotoğraf yüklenemedi. Tekrar deneyiniz.']);
            }

            $validated['image'] = $imagePath;
        }

        try {
            $product = Product::create($validated);

            foreach ($rawOptions as $option) {
                $groupName = trim((string) ($option['group_name'] ?? ''));
                $optionName = trim((string) ($option['name'] ?? ''));

                if ($groupName === '' || $optionName === '') {
                    continue;
                }

                $product->options()->create([
                    'group_name' => $groupName,
                    'name' => $optionName,
                    'extra_price' => (int) round(((float) ($option['extra_price'] ?? 0)) * 100),
                ]);
            }
        } catch (Throwable $exception) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        return redirect()->route('admin.products.index')->with('success', 'Ürün başarıyla eklendi.');
    }

    public function edit(Product $product)
    {
        $categories = Category::orderBy('sort_order')->orderBy('id')->get();

        $product->load(['options' => fn ($query) => $query->orderBy('group_name')->orderBy('id')]);

        return view('admin.products.edit', compact('product', 'categories'));
    }


    public function update(StoreProductRequest $request, Product $product)
    {
        $validated = $request->validated();
        unset($validated['image'], $validated['remove_image'], $validated['options']);
        $validated['is_available'] = $request->boolean('is_available');
        $validated['tags'] = array_values(array_unique($validated['tags'] ?? []));
        $oldImage = $product->image;
        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');

            if (! $imagePath) {
                throw ValidationException::withMessages(['image' => 'Fotoğraf yüklenemedi. Tekrar deneyiniz.']);
            }

            $validated['image'] = $imagePath;
        } elseif ($request->boolean('remove_image')) {
            $validated['image'] = null;
        }

        try {
            $product->update($validated);
        } catch (Throwable $exception) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

        if ($oldImage && $oldImage !== $product->image) {
            if (! Storage::disk('public')->delete($oldImage)) {
                return redirect()->route('admin.products.index')->with('warning', 'Ürün güncellendi; eski fotoğraf dosyası temizlenemedi.');
            }
        }

        return redirect()->route('admin.products.index')->with('success', 'Ürün başarıyla güncellendi.');
    }


    public function destroy(Product $product)
    {
        $imagePath = $product->image;
        $product->delete();

        if ($imagePath && ! Storage::disk('public')->delete($imagePath)) {
            return redirect()->route('admin.products.index')->with('warning', 'Ürün silindi; fotoğraf dosyası temizlenemedi.');
        }

        return redirect()->route('admin.products.index')->with('success', 'Ürün başarıyla silindi.');
    }
}
