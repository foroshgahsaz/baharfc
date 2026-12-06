<?php

namespace App\Enums;

enum ShopPageProductSource: string
{
    case Category = 'category';
    case Manual = 'manual';
    case Featured = 'featured';
    case Latest = 'latest';
    case SpecialDeals = 'special_deals';

    public function label(): string
    {
        return match ($this) {
            self::Category => 'از دسته‌بندی',
            self::Manual => 'انتخاب دستی محصولات',
            self::Featured => 'محصولات ویژه',
            self::Latest => 'جدیدترین‌ها',
            self::SpecialDeals => 'پیشنهاد شگفت‌انگیز (تخفیف‌دار)',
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