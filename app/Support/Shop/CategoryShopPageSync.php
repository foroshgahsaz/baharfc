<?php

namespace App\Support\Shop;

use App\Enums\ShopPageStatus;
use App\Enums\ShopPageType;
use App\Filament\Resources\ShopPages\Schemas\ShopPageBlocks;
use App\Models\Category;
use App\Models\ShopPage;

final class CategoryShopPageSync
{
    /**
     * @param  array<string, mixed>  $state
     */
    public static function sync(Category $category, array $state): void
    {
        if (! ($state['storefront_page_enabled'] ?? false)) {
            ShopPage::query()->where('category_id', $category->id)->delete();

            return;
        }

        $status = ShopPageStatus::tryFrom((string) ($state['storefront_page_status'] ?? ''))
            ?? ShopPageStatus::Draft;

        $blocks = ShopPageBlockNormalizer::normalize($state['storefront_page_blocks'] ?? []);
        if ($blocks === []) {
            $blocks = ShopPageBlocks::starterCategoryBlocks();
        }

        ShopPage::query()->updateOrCreate(
            ['category_id' => $category->id],
            [
                'title' => $category->name,
                'type' => ShopPageType::Category,
                'status' => $status,
                'blocks' => $blocks,
                'is_home' => false,
                'slug' => null,
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function formDefaults(Category $category): array
    {
        $page = ShopPage::query()->where('category_id', $category->id)->first();

        return [
            'storefront_page_enabled' => $page !== null,
            'storefront_page_status' => ($page?->status ?? ShopPageStatus::Draft)->value,
            'storefront_page_blocks' => ShopPageBlockNormalizer::normalize($page?->blocks ?? []),
        ];
    }
}