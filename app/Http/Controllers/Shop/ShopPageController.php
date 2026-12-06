<?php

namespace App\Http\Controllers\Shop;

use App\Enums\ShopPageType;
use App\Http\Controllers\Controller;
use App\Models\ShopPage;
use App\Services\Shop\ResolveShopPageBlocks;
use App\Support\SchemaGuard;
use Illuminate\View\View;

class ShopPageController extends Controller
{
    public function __construct(
        protected ResolveShopPageBlocks $blocks,
    ) {}

    public function show(string $slug): View
    {
        abort_unless(SchemaGuard::hasTable('shop_pages'), 404);

        $page = ShopPage::query()
            ->published()
            ->where('type', ShopPageType::Static)
            ->where('slug', $slug)
            ->firstOrFail();

        abort_unless($page->hasBlocks(), 404);

        $blocks = $this->blocks->hydrate($page->blocks ?? []);

        return view('shop.page-builder.show', [
            'shopPage' => $page,
            'blocks' => $blocks,
            'mainClass' => 'container home-main shop-page-builder',
            'title' => $page->title,
            'pageMetaDescription' => $page->meta_description,
        ]);
    }
}