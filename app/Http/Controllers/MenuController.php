<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\MenuSetting;
use App\Models\Product;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search', '');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $selectedTag = $request->query('tag', '');
        $selectedTag = is_string($selectedTag) && array_key_exists($selectedTag, Product::AVAILABLE_TAGS)
            ? $selectedTag
            : '';

        $filter = function ($query) use ($search, $selectedTag) {
            if ($search !== '') {
                $query->where('name', 'like', '%' . $search . '%');
            }
            if ($selectedTag !== '') {
                $query->whereJsonContains('tags', $selectedTag);
            }
        };

        $categories = Category::where('is_active', true)
            ->whereHas('products', $filter)
            ->with(['products' => function ($query) use ($filter) {
                $filter($query);
                $query->orderBy('name')->orderBy('id');
            }])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $setting = MenuSetting::find(1);

        return view('menu.index', compact('categories', 'search', 'selectedTag', 'setting'));
    }
}
