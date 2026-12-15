<?php

namespace App\Services\Sms;

use App\Models\ShopSetting;

final class ShopSettingDisplayName
{
    public static function resolve(): string
    {
        return ShopSetting::current()->displaySiteName();
    }
}
