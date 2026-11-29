<?php

namespace App\Support;

use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class MobileSearchHub
{
    /**
     * @return list<string>
     */
    public static function popularTerms(): array
    {
        $settings = ShopAppearance::settings();
        if (Schema::hasColumn('shop_settings', 'mobile_search_suggestions')) {
            $raw = $settings->mobile_search_suggestions;
            if (is_array($raw) && $raw !== []) {
                return array_values(array_filter(array_map(
                    fn ($term) => is_string($term) ? trim($term) : '',
                    $raw,
                )));
            }
        }

        return [
            'مانتو',
            'شلوار جین',
            'پیراهن مردانه',
            'تیشرت',
            'کفش اسپرت',
            'کیف دستی',
        ];
    }

    /**
     * @return Collection<int, Category>
     */
    public static function browseCategories(): Collection
    {
        if (! Schema::hasTable('categories')) {
            return collect();
        }

        return Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(12)
            ->get(['id', 'name', 'slug']);
    }

    /**
     * @return array{popular: list<string>, categories: Collection<int, Category>, site_name: string}
     */
    public static function data(): array
    {
        return [
            'popular' => self::popularTerms(),
            'categories' => self::browseCategories(),
            'site_name' => ShopAppearance::siteName(),
        ];
    }
}