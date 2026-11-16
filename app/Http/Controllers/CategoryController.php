<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\ReorderCategoriesRequest;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{

    public function index()
    {
        $categories = Category::query()
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.categories.index', compact('categories'));
    }


    public function create()
    {
        return view('admin.categories.create');
    }


    public function store(StoreCategoryRequest $request)
    {
        $validated = $request->validated();
        $baseSlug = Str::slug($validated['name']) ?: 'kategori';
        $baseSlug = substr($baseSlug, 0, 240);
        $slug = $baseSlug;
        $suffix = 2;

        while (Category::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $suffix;
            $suffix++;
        }

        $validated['slug'] = $slug;
        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = (Category::max('sort_order') ?? 0) + 1;

        Category::create($validated);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori başarıyla eklendi');
    }


    public function reorder(ReorderCategoriesRequest $request)
    {
        $ids = array_map('intval', $request->validated()['categories']);

        DB::transaction(function () use ($ids) {
            $currentIds = Category::orderBy('id')->lockForUpdate()->get()->modelKeys();
            $submittedIds = $ids;
            sort($currentIds);
            sort($submittedIds);

            if ($currentIds !== $submittedIds) {
                throw ValidationException::withMessages([
                    'categories' => 'Kategori listesi değişmiş. Sayfayı yenileyip tekrar deneyiniz.',
                ]);
            }

            foreach ($ids as $index => $id) {
                Category::whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json(['message' => 'Kategori sırası kaydedildi.']);
    }


    public function edit(Category $category)
    {
        return view('admin.categories.edit', compact('category'));
    }


    public function update(StoreCategoryRequest $request, Category $category)
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active');

        $category->update($validated);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori başarıyla güncellendi.');
    }


    public function destroy(Category $category)
    {
        $imagePaths = $category->products()
            ->whereNotNull('image')
            ->pluck('image')
            ->filter()
            ->all();

        $category->delete();

        if ($imagePaths !== []) {
            $deleted = Storage::disk('public')->delete($imagePaths);

            if (! $deleted) {
                return redirect()->route('admin.categories.index')->with('warning', 'Kategori ve ürünler silindi; bazı fotoğraf dosyaları temizlenemedi.');
            }
        }

        return redirect()->route('admin.categories.index')->with('success', 'Kategori ve bağlı ürünleri başarıyla silindi.');
    }
}
