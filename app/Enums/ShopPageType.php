<?php

namespace App\Enums;

enum ShopPageType: string
{
    case Home = 'home';
    case Static = 'static';
    case Category = 'category';
    case BlogIndex = 'blog_index';
    case ProductsIndex = 'products_index';
    case Contact = 'contact';

    public function label(): string
    {
        return match ($this) {
            self::Home => 'صفحه اصلی',
            self::Static => 'صفحه ثابت',
            self::Category => 'صفحه دسته‌بندی',
            self::BlogIndex => 'صفحه آرشیو بلاگ',
            self::ProductsIndex => 'صفحه فروشگاه (همه محصولات)',
            self::Contact => 'صفحه تماس با ما',
        };
    }

    public function isSingleton(): bool
    {
        return match ($this) {
            self::Home, self::BlogIndex, self::ProductsIndex, self::Contact => true,
            default => false,
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}