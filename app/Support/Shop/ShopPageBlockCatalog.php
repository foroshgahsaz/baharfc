<?php

namespace App\Support\Shop;

use App\Enums\ShopPageProductSource;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

final class ShopPageBlockCatalog
{
    /**
     * @return array{accent: string, hint: string, search: string}
     */
    public static function meta(string $type): array
    {
        return match ($type) {
            'hero_banners' => [
                'accent' => 'violet',
                'hint' => 'اسلایدر تمام‌عرض با لینک و تصویر',
                'search' => 'هیرو اسلایدر بنر',
            ],
            'category_carousel' => [
                'accent' => 'sky',
                'hint' => 'دایره‌های دسته‌بندی افقی',
                'search' => 'دسته کتگوری',
            ],
            'special_deals' => [
                'accent' => 'fuchsia',
                'hint' => 'بخش پیشنهاد شگفت‌انگیز',
                'search' => 'تخفیف amazing',
            ],
            'product_carousel' => [
                'accent' => 'emerald',
                'hint' => 'ردیف محصولات با دکمه بیشتر',
                'search' => 'کاروسل اسلایدر محصول',
            ],
            'product_grid' => [
                'accent' => 'emerald',
                'hint' => 'شبکه کارت محصول',
                'search' => 'گرید شبکه',
            ],
            'rich_text' => [
                'accent' => 'amber',
                'hint' => 'عنوان و متن آزاد',
                'search' => 'html محتوا',
            ],
            'newsletter' => [
                'accent' => 'rose',
                'hint' => 'فرم عضویت خبرنامه',
                'search' => 'ایمیل',
            ],
            'blog_posts' => [
                'accent' => 'indigo',
                'hint' => 'کارت‌های آخرین مطالب منتشرشده',
                'search' => 'بلاگ مقاله مطالب',
            ],
            'image_banner' => [
                'accent' => 'orange',
                'hint' => 'یک تصویر بنری با لینک',
                'search' => 'بنر تصویر',
            ],
            'category_header' => [
                'accent' => 'slate',
                'hint' => 'مسیر + عنوان دسته',
                'search' => 'breadcrumb',
            ],
            'catalog_listing' => [
                'accent' => 'slate',
                'hint' => 'فیلتر کنار لیست محصولات دسته',
                'search' => 'فیلتر کاتالوگ',
            ],
            'products_catalog_listing' => [
                'accent' => 'slate',
                'hint' => 'فهرست کل محصولات فروشگاه',
                'search' => 'فروشگاه همه',
            ],
            'blog_header' => [
                'accent' => 'indigo',
                'hint' => 'عنوان صفحه بلاگ',
                'search' => 'مقاله',
            ],
            'blog_listing' => [
                'accent' => 'indigo',
                'hint' => 'لیست پست‌ها + سایدبار',
                'search' => 'بلاگ مطالب',
            ],
            'contact_form' => [
                'accent' => 'cyan',
                'hint' => 'فرم تماس با ما',
                'search' => 'پشتیبانی',
            ],
            default => [
                'accent' => 'gray',
                'hint' => 'ویجت صفحه فروشگاه',
                'search' => '',
            ],
        };
    }

    public static function pickerLabel(string $baseLabel, string $type): string|Htmlable
    {
        $meta = self::meta($type);
        $hint = e($meta['hint']);
        $search = e(trim($baseLabel.' '.$meta['search']));
        $accent = e($meta['accent']);

        return new HtmlString(
            '<span class="spb-picker-label" data-spb-search="'.$search.'" data-spb-accent="'.$accent.'">'.
            '<span class="spb-picker-label__title">'.e($baseLabel).'</span>'.
            '<span class="spb-picker-label__hint">'.$hint.'</span>'.
            '</span>'
        );
    }

    /**
     * @param  array<string, mixed>|null  $state
     */
    public static function summary(string $type, ?array $state): string
    {
        $state ??= [];

        return match ($type) {
            'hero_banners' => ($state['source'] ?? 'admin_banners') === 'manual'
                ? 'اسلاید دستی'
                : 'اسلایدر پنل',
            'category_carousel' => ($state['mode'] ?? 'show_on_home') === 'selected'
                ? 'دسته‌های انتخابی'
                : 'دسته‌های صفحه اصلی',
            'product_carousel', 'product_grid' => filled($state['title'] ?? null)
                ? (string) $state['title']
                : self::productSourceLabel($state),
            'rich_text' => filled($state['heading'] ?? null) ? (string) $state['heading'] : 'متن آزاد',
            'image_banner' => filled($state['alt'] ?? null) ? (string) $state['alt'] : 'بنر تصویری',
            'blog_header' => (string) ($state['heading'] ?? 'بلاگ'),
            'contact_form' => (string) ($state['heading'] ?? 'فرم تماس'),
            'special_deals' => (string) ($state['title'] ?? 'پیشنهاد شگفت‌انگیز'),
            'blog_posts' => filled($state['title'] ?? null) ? (string) $state['title'] : 'آخرین مقالات',
            default => '',
        };
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private static function productSourceLabel(array $state): string
    {
        $source = ShopPageProductSource::tryFrom((string) ($state['source'] ?? ''));

        return match ($source) {
            ShopPageProductSource::Featured => 'محصولات ویژه',
            ShopPageProductSource::Latest => 'جدیدترین‌ها',
            ShopPageProductSource::SpecialDeals => 'تخفیف‌های ویژه',
            ShopPageProductSource::Manual => 'انتخاب دستی',
            ShopPageProductSource::Category => 'محصولات دسته',
            default => 'محصولات',
        };
    }
}
