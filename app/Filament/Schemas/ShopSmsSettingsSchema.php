<?php

namespace App\Filament\Schemas;

use App\Support\SchemaGuard;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

final class ShopSmsSettingsSchema
{
    /**
     * @return list<string>
     */
    public static function fieldKeys(): array
    {
        return [
            'sms_driver',
            'sms_ippanel_api_key',
            'sms_ippanel_from_number',
            'sms_ippanel_base_url',
            'sms_otp_enabled',
            'sms_otp_pattern_code',
            'sms_otp_pattern_param',
            'sms_order_paid_enabled',
            'sms_order_paid_pattern_code',
            'sms_order_paid_param_order',
            'sms_order_paid_param_amount',
            'sms_order_shipped_enabled',
            'sms_order_shipped_pattern_code',
            'sms_order_shipped_param_order',
        ];
    }

    public static function tableReady(): bool
    {
        return SchemaGuard::hasColumn('shop_settings', 'sms_driver');
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('اتصال IPPanel')
                    ->description('مستندات: docs.ippanel.com — اگر فیلدها خالی باشند، مقادیر `.env` روی سرور استفاده می‌شود.')
                    ->icon(Heroicon::OutlinedLink)
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('sms_driver')
                            ->label('درایور پیامک')
                            ->options([
                                '' => 'پیش‌فرض سرور (.env)',
                                'log' => 'فقط لاگ (تست)',
                                'ippanel' => 'IPPanel (واقعی)',
                            ])
                            ->native(false),
                        TextInput::make('sms_ippanel_from_number')
                            ->label('شماره خط ارسال (سرشماره)')
                            ->placeholder('+983000505')
                            ->maxLength(30)
                            ->helperText('از «دریافت خطوط مجاز IPPanel» در همین صفحه استفاده کنید. مثال مستندات +983000505 فقط نمونه است؛ خط واقعی شما ممکن است +981000… باشد.'),
                        TextInput::make('sms_ippanel_api_key')
                            ->label('کلید API')
                            ->password()
                            ->revealable()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText('برای تغییر ندادن کلید فعلی، این فیلد را خالی بگذارید.'),
                        TextInput::make('sms_ippanel_base_url')
                            ->label('آدرس API (اختیاری)')
                            ->placeholder('https://edge.ippanel.com/v1')
                            ->helperText('هر دو فرم `…/v1` یا `…/v1/api` پذیرفته می‌شود؛ معادل نمونهٔ curl: edge.ippanel.com/v1/api/send')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
                Section::make('ورود مشتری (OTP)')
                    ->icon(Heroicon::OutlinedDevicePhoneMobile)
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('sms_otp_enabled')
                            ->label('فعال')
                            ->default(true)
                            ->columnSpanFull(),
                        TextInput::make('sms_otp_pattern_code')
                            ->label('کد پترن')
                            ->maxLength(80),
                        TextInput::make('sms_otp_pattern_param')
                            ->label('نام متغیر در پترن')
                            ->default('code')
                            ->maxLength(40)
                            ->helperText('دقیقاً همان نام متغیر در پترن IPPanel (حساس به حروف؛ مثلاً CODE یا code). در params نمونهٔ curl مقدار واقعی OTP می‌آید نه «integer».'),
                    ]),
                Section::make('سفارش — پرداخت موفق')
                    ->icon(Heroicon::OutlinedCreditCard)
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('sms_order_paid_enabled')
                            ->label('ارسال پس از پرداخت موفق')
                            ->default(true)
                            ->columnSpanFull(),
                        TextInput::make('sms_order_paid_pattern_code')
                            ->label('کد پترن')
                            ->maxLength(80),
                        TextInput::make('sms_order_paid_param_order')
                            ->label('نام متغیر شماره سفارش')
                            ->default('order_number')
                            ->maxLength(40),
                        TextInput::make('sms_order_paid_param_amount')
                            ->label('نام متغیر مبلغ')
                            ->default('amount')
                            ->maxLength(40),
                    ]),
                Section::make('سفارش — ارسال مرسوله')
                    ->icon(Heroicon::OutlinedTruck)
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('sms_order_shipped_enabled')
                            ->label('ارسال هنگام تغییر وضعیت به «ارسال‌شده»')
                            ->default(true)
                            ->columnSpanFull(),
                        TextInput::make('sms_order_shipped_pattern_code')
                            ->label('کد پترن')
                            ->maxLength(80),
                        TextInput::make('sms_order_shipped_param_order')
                            ->label('نام متغیر شماره سفارش')
                            ->default('order_number')
                            ->maxLength(40)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
