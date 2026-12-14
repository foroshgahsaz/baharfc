<?php

namespace App\Enums;

enum TrafficReferrerSource: string
{
    case Direct = 'direct';
    case OrganicSearch = 'organic_search';
    case Social = 'social';
    case Referral = 'referral';
    case Campaign = 'campaign';
    case Internal = 'internal';

    public function label(): string
    {
        return match ($this) {
            self::Direct => 'مستقیم',
            self::OrganicSearch => 'جستجوی ارگانیک',
            self::Social => 'شبکه اجتماعی',
            self::Referral => 'ارجاع سایت دیگر',
            self::Campaign => 'کمپین (UTM)',
            self::Internal => 'داخلی',
        };
    }
}
