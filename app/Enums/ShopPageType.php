<?php

namespace App\Enums;

enum ShopPageType: string
{
    case Home = 'home';
    case Static = 'static';
    case Category = 'category';

    public function label(): string
    {
        return match ($this) {
            self::Home => 'صفحه اصلی',
            self::Static => 'صفحه ثابت',
            self::Category => 'صفحه دسته‌بندی',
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