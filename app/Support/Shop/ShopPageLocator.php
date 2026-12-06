<?php

namespace App\Support\Shop;

use App\Enums\ShopPageType;
use App\Models\ShopPage;
use App\Support\SchemaGuard;
use Illuminate\Database\Eloquent\Builder;

final class ShopPageLocator
{
    public static function publishedHome(): ?ShopPage
    {
        if (! SchemaGuard::hasTable('shop_pages')) {
            return null;
        }

        return ShopPage::query()
            ->published()
            ->where(function (Builder $query): void {
                $query
                    ->where('is_home', true)
                    ->orWhere('type', ShopPageType::Home);
            })
            ->orderByDesc('is_home')
            ->orderByDesc('updated_at')
            ->get()
            ->first(fn (ShopPage $page) => ShopPageBlockNormalizer::hasRenderableBlocks($page->blocks));
    }

    public static function publishedSystem(ShopPageType $type): ?ShopPage
    {
        if (! SchemaGuard::hasTable('shop_pages')) {
            return null;
        }

        return ShopPage::query()
            ->published()
            ->where('type', $type)
            ->orderByDesc('updated_at')
            ->get()
            ->first(fn (ShopPage $page) => ShopPageBlockNormalizer::hasRenderableBlocks($page->blocks));
    }

    public static function publishedForCategory(int $categoryId): ?ShopPage
    {
        if (! SchemaGuard::hasTable('shop_pages')) {
            return null;
        }

        $page = ShopPage::query()
            ->published()
            ->where('type', ShopPageType::Category)
            ->where('category_id', $categoryId)
            ->first();

        if ($page === null || ! ShopPageBlockNormalizer::hasRenderableBlocks($page->blocks)) {
            return null;
        }

        return $page;
    }
}