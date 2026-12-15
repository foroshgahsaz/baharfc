<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\ChecksAdminPageAccess;
use App\Support\ShopSmsConfig;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class NotificationSettings extends Page
{
    use ChecksAdminPageAccess;

    protected static function adminPagePermission(): string
    {
        return 'settings.notifications';
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?string $navigationLabel = 'اعلان‌ها';

    protected static ?string $title = 'تنظیمات اعلان (SMS / ایمیل)';

    protected static string|UnitEnum|null $navigationGroup = 'تنظیمات';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.notification-settings';

    public function getViewData(): array
    {
        $sms = ShopSmsConfig::resolve();

        return [
            'smsDriver' => $sms->driver,
            'smsUsesIppanel' => $sms->usesIppanel(),
            'smsOtpEnabled' => $sms->otpEnabled,
            'smsOrderPaidEnabled' => $sms->orderPaidEnabled,
            'smsOrderShippedEnabled' => $sms->orderShippedEnabled,
            'shopSettingsUrl' => ShopSettings::getUrl(),
            'mailMailer' => config('mail.default'),
            'mailFrom' => config('mail.from.address'),
        ];
    }
}
