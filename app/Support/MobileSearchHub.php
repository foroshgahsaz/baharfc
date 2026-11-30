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
    public static function defaultPopularTerms(): array
    {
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
     * @return list<string>
     */
    public static function popularTerms(): array
    {
        $settings = ShopAppearance::settings();
        if (Schema::hasColumn('shop_settings', 'mobile_search_suggestions')) {
            $raw = $settings->mobile_search_suggestions;
            if (is_array($raw) && $raw !== []) {
                $terms = array_values(array_filter(array_map(
                    fn ($term) => is_string($term) ? trim($term) : '',
                    $raw,
                )));

                if ($terms !== []) {
                    return $terms;
                }
            }
        }

        return self::defaultPopularTerms();
    }

    public static function showPopular(): bool
    {
        if (! Schema::hasColumn('shop_settings', 'mobile_search_show_popular')) {
            return true;
        }

        return (bool) ShopAppearance::settings()->mobile_search_show_popular;
    }

    public static function showCategories(): bool
    {
        if (! Schema::hasColumn('shop_settings', 'mobile_search_show_categories')) {
            return true;
        }

        return (bool) ShopAppearance::settings()->mobile_search_show_categories;
    }

    public static function searchPlaceholder(): string
    {
        $settings = ShopAppearance::settings();
        $siteName = ShopAppearance::siteName();

        if (Schema::hasColumn('shop_settings', 'mobile_search_placeholder')
            && filled($settings->mobile_search_placeholder)) {
            return (string) $settings->mobile_search_placeholder;
        }

        return 'جستجو در تمام محصولات '.$siteName.'…';
    }

    public static function popularSectionTitle(): string
    {
        $settings = ShopAppearance::settings();
        if (Schema::hasColumn('shop_settings', 'mobile_search_popular_title')
            && filled($settings->mobile_search_popular_title)) {
            return (string) $settings->mobile_search_popular_title;
        }

        return 'جستجوهای پر تکرار';
    }

    public static function categoriesSectionTitle(): string
    {
        $settings = ShopAppearance::settings();
        if (Schema::hasColumn('shop_settings', 'mobile_search_categories_title')
            && filled($settings->mobile_search_categories_title)) {
            return (string) $settings->mobile_search_categories_title;
        }

        return 'دسته‌بندی‌ها';
    }

    public static function categoryLimit(): int
    {
        $settings = ShopAppearance::settings();
        if (Schema::hasColumn('shop_settings', 'mobile_search_category_limit')) {
            $limit = (int) ($settings->mobile_search_category_limit ?? 12);

            return max(1, min(24, $limit));
        }

        return 12;
    }

    /**
     * @return Collection<int, Category>
     */
    public static function browseCategories(): Collection
    {
        if (! self::showCategories() || ! Schema::hasTable('categories')) {
            return collect();
        }

        return Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(self::categoryLimit())
            ->get(['id', 'name', 'slug']);
    }

    /**
     * @return array{enabled: bool, badge: string, title: string, cta: string, url: string}
     */
    public static function promoBanner(): array
    {
        $settings = ShopAppearance::settings();
        $siteName = ShopAppearance::siteName();

        $enabled = true;
        if (Schema::hasColumn('shop_settings', 'mobile_search_promo_enabled')) {
            $enabled = (bool) $settings->mobile_search_promo_enabled;
        }

        $badge = 'فروش ویژه';
        if (Schema::hasColumn('shop_settings', 'mobile_search_promo_badge') && filled($settings->mobile_search_promo_badge)) {
            $badge = (string) $settings->mobile_search_promo_badge;
        }

        $title = 'تخفیف‌های شگفت‌انگیز '.$siteName;
        if (Schema::hasColumn('shop_settings', 'mobile_search_promo_title') && filled($settings->mobile_search_promo_title)) {
            $title = (string) $settings->mobile_search_promo_title;
        }

        $cta = 'مشاهده کالاها';
        if (Schema::hasColumn('shop_settings', 'mobile_search_promo_cta') && filled($settings->mobile_search_promo_cta)) {
            $cta = (string) $settings->mobile_search_promo_cta;
        }

        $url = route('products.index', ['sort' => 'price_desc']);
        if (Schema::hasColumn('shop_settings', 'mobile_search_promo_url') && filled($settings->mobile_search_promo_url)) {
            $url = self::resolvePromoUrl((string) $settings->mobile_search_promo_url);
        }

        return [
            'enabled' => $enabled,
            'badge' => $badge,
            'title' => $title,
            'cta' => $cta,
            'url' => $url,
        ];
    }

    public static function resolvePromoUrl(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return route('products.index');
        }

        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
            return $raw;
        }

        if (str_starts_with($raw, '/')) {
            return url($raw);
        }

        return url('/'.$raw);
    }

    /**
     * @return array{
     *     popular: list<string>,
     *     categories: Collection<int, Category>,
     *     site_name: string,
     *     search_placeholder: string,
     *     show_popular: bool,
     *     show_categories: bool,
     *     popular_title: string,
     *     categories_title: string,
     *     promo: array{enabled: bool, badge: string, title: string, cta: string, url: string}
     * }
     */
    public static function data(): array
    {
        return [
            'popular' => self::showPopular() ? self::popularTerms() : [],
            'categories' => self::browseCategories(),
            'site_name' => ShopAppearance::siteName(),
            'search_placeholder' => self::searchPlaceholder(),
            'show_popular' => self::showPopular(),
            'show_categories' => self::showCategories(),
            'popular_title' => self::popularSectionTitle(),
            'categories_title' => self::categoriesSectionTitle(),
            'promo' => self::promoBanner(),
        ];
    }
}