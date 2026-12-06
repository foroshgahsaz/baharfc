<?php

namespace App\Support\Shop;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final class CatalogPageData
{
    /**
     * @return array{
     *   products: LengthAwarePaginator,
     *   category: ?Category,
     *   categories: Collection,
     *   sidebarChildCategories: Collection,
     *   brands: Collection,
     *   selectedBrand: ?Brand,
     *   sort: string,
     *   search: string,
     *   formAction: string,
     * }
     */
    public static function fromRequest(Request $request, ?Category $category = null): array
    {
        $query = Product::query()
            ->with(['category', 'brand'])
            ->where('is_active', true);

        if ($category !== null) {
            $query->where('category_id', $category->id);
        } elseif ($slug = $request->string('category')->toString()) {
            $category = Category::query()
                ->with('parent')
                ->where('slug', $slug)
                ->where('is_active', true)
                ->firstOrFail();
            $query->where('category_id', $category->id);
        }

        $brandSlug = $request->string('brand')->toString();
        $selectedBrand = null;
        if ($brandSlug !== '') {
            $selectedBrand = Brand::query()->where('slug', $brandSlug)->where('is_active', true)->first();
            if ($selectedBrand) {
                $query->where('brand_id', $selectedBrand->id);
            }
        }

        $search = $request->string('q')->trim()->toString();
        $query->search($search);

        if ($request->filled('min_price')) {
            $query->where('price', '>=', (int) $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', (int) $request->input('max_price'));
        }

        $sort = $request->string('sort', 'newest')->toString();
        match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name' => $query->orderBy('name'),
            default => $query->latest(),
        };

        $products = $query->paginate(12)->withQueryString();

        $sidebarCategories = Category::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        $sidebarChildCategories = ($category ?? null)
            ? Category::query()
                ->where('is_active', true)
                ->where('parent_id', $category->id)
                ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
                ->orderBy('sort_order')
                ->get()
            : collect();

        return [
            'products' => $products,
            'category' => $category ?? null,
            'categories' => $sidebarCategories,
            'sidebarChildCategories' => $sidebarChildCategories,
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'selectedBrand' => $selectedBrand,
            'sort' => $sort,
            'search' => $search,
            'formAction' => ($category ?? null)
                ? route('categories.show', $category->slug)
                : route('products.index'),
        ];
    }
}