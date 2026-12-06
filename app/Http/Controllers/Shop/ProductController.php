<?php

namespace App\Http\Controllers\Shop;

use App\Enums\ShopPageType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ShopPage;
use App\Services\Shop\ResolveShopPageBlocks;
use App\Support\SchemaGuard;
use App\Support\Shop\CatalogPageData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        protected ResolveShopPageBlocks $pageBlocks,
    ) {}

    public function index(Request $request): View
    {
        $catalog = CatalogPageData::fromRequest($request);

        return view('shop.products.index', array_merge($catalog, [
            'mainClass' => 'container',
        ]));
    }

    public function category(Request $request, string $slug): View
    {
        $category = Category::query()
            ->with('parent')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $catalog = CatalogPageData::fromRequest($request, $category);

        if (SchemaGuard::hasTable('shop_pages')) {
            $shopPage = ShopPage::query()
                ->published()
                ->where('type', ShopPageType::Category)
                ->where('category_id', $category->id)
                ->first();

            if ($shopPage && $shopPage->hasBlocks()) {
                $blocks = $this->pageBlocks->hydrate($shopPage->blocks ?? [], [
                    'catalog' => $catalog,
                ]);

                return view('shop.page-builder.show', [
                    'shopPage' => $shopPage,
                    'blocks' => $blocks,
                    'mainClass' => 'container shop-page-builder',
                    'title' => $shopPage->title ?: $category->name,
                    'pageMetaDescription' => $shopPage->meta_description,
                ]);
            }
        }

        return view('shop.products.index', array_merge($catalog, [
            'mainClass' => 'container',
        ]));
    }

    public function show(string $slug): View
    {
        $product = Product::query()
            ->with([
                'category.parent',
                'category.parent.parent',
                'category.parent.parent.parent',
                'brand',
                'images',
                'activeVariants',
            ])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $related = Product::query()
            ->where('is_active', true)
            ->where('id', '!=', $product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->orderBy('sort_order')
            ->limit(12)
            ->get();

        if ($related->count() < 8) {
            $exclude = $related->pluck('id')->push($product->id);
            $fallback = Product::query()
                ->where('is_active', true)
                ->whereNotIn('id', $exclude)
                ->orderBy('sort_order')
                ->limit(12 - $related->count())
                ->get();
            $related = $related->concat($fallback);
        }

        $reviewCount = $product->approvedReviews()->count();
        $reviewAverage = $reviewCount > 0 ? round((float) $product->approvedReviews()->avg('rating'), 1) : 0;
        $questionCount = $product->approvedQuestions()->count();

        return view('shop.products.show', [
            'product' => $product,
            'related' => $related,
            'reviewCount' => $reviewCount,
            'reviewAverage' => $reviewAverage,
            'questionCount' => $questionCount,
        ]);
    }
}