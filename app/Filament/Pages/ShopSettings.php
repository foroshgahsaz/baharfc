<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\ChecksAdminPageAccess;
use App\Filament\Forms\Components\MediaPicker;
use App\Models\ShopSetting;
use App\Support\MobileSearchHub;
use App\Support\SchemaGuard;
use App\Support\ShopMobileNav;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class ShopSettings extends Page implements HasSchemas
{
    use ChecksAdminPageAccess;
    use InteractsWithSchemas;

    protected static function adminPagePermission(): string
    {
        return 'settings.shop';
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'تنظیمات سایت';

    protected static ?string $title = 'تنظیمات عمومی فروشگاه';

    protected static string|UnitEnum|null $navigationGroup = 'تنظیمات';

    protected static ?int $navigationSort = -1;

    protected static ?string $slug = 'shop-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $data = ShopSetting::current()->toArray();

        foreach (array_keys($data) as $key) {
            if (! SchemaGuard::hasColumn('shop_settings', $key)) {
                unset($data[$key]);
            }
        }

        unset($data['sms_ippanel_api_key']);

        $this->form->fill($data);
    }

    protected static function smsSettingsReady(): bool
    {
        return SchemaGuard::hasColumn('shop_settings', 'sms_driver');
    }

    protected static function contactFormSettingsReady(): bool
    {
        return SchemaGuard::hasColumn('shop_settings', 'contact_form_enabled');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->statePath('data')
            ->components([
                TextInput::make('site_name')->label('عنوان سایت')->maxLength(120)->columnSpanFull(),
                TextInput::make('logo_wordmark')->label('متن لوگو (اگر تصویر ندارید)')->maxLength(80),
                MediaPicker::make('logo_path')
                    ->label('لوگو')
                    ->imagesOnly()
                    ->helperText('از کتابخانه رسانه انتخاب کنید یا ابتدا در «کتابخانهٔ رسانه» آپلود کنید.'),
                Textarea::make('site_description')->label('توضیح کوتاه فروشگاه')->rows(2)->columnSpanFull(),
                Textarea::make('meta_description')->label('توضیح SEO')->rows(2)->columnSpanFull(),
                ColorPicker::make('accent_color')->label('رنگ تأکید (برند)'),
                TextInput::make('contact_phone')->label('تلفن تماس')->tel(),
                TextInput::make('contact_email')->label('ایمیل تماس')->email(),
                Toggle::make('contact_form_enabled')
                    ->label('نمایش صفحه و فرم تماس در سایت')
                    ->default(true)
                    ->visible(fn (): bool => static::contactFormSettingsReady())
                    ->columnSpanFull(),
                TextInput::make('contact_form_title')
                    ->label('عنوان صفحه تماس')
                    ->default('تماس با ما')
                    ->maxLength(120)
                    ->visible(fn (): bool => static::contactFormSettingsReady())
                    ->columnSpanFull(),
                Textarea::make('contact_form_intro')
                    ->label('متن راهنما بالای فرم')
                    ->rows(3)
                    ->visible(fn (): bool => static::contactFormSettingsReady())
                    ->columnSpanFull(),
                TextInput::make('contact_form_success_message')
                    ->label('پیام پس از ارسال موفق')
                    ->maxLength(255)
                    ->visible(fn (): bool => static::contactFormSettingsReady())
                    ->columnSpanFull(),
                Toggle::make('contact_form_show_phone')
                    ->label('فیلد تلفن در فرم')
                    ->default(true)
                    ->visible(fn (): bool => static::contactFormSettingsReady()),
                Toggle::make('contact_form_require_phone')
                    ->label('تلفن اجباری')
                    ->default(false)
                    ->visible(fn (): bool => static::contactFormSettingsReady()),
                Toggle::make('contact_form_show_subject')
                    ->label('فیلد موضوع در فرم')
                    ->default(true)
                    ->visible(fn (): bool => static::contactFormSettingsReady()),
                Toggle::make('contact_form_require_subject')
                    ->label('موضوع اجباری')
                    ->default(false)
                    ->visible(fn (): bool => static::contactFormSettingsReady()),
                Textarea::make('footer_text')->label('متن فوتر')->rows(2)->columnSpanFull(),
                Toggle::make('mobile_header_search_icon')
                    ->label('جستجو با آیکون در موبایل (شبیه چینی‌بازار)')
                    ->default(true)
                    ->visible(fn (): bool => SchemaGuard::hasColumn('shop_settings', 'mobile_header_search_icon'))
                    ->columnSpanFull(),
                Toggle::make('mobile_bottom_nav_enabled')
                    ->label('منوی استیکی پایین صفحه در موبایل')
                    ->default(true)
                    ->visible(fn (): bool => SchemaGuard::hasColumn('shop_settings', 'mobile_bottom_nav_enabled'))
                    ->columnSpanFull(),
                CheckboxList::make('mobile_bottom_nav_items')
                    ->label('آیتم‌های منوی پایین موبایل')
                    ->options([
                        'home' => 'خانه',
                        'categories' => 'دسته‌بندی‌ها',
                        'search' => 'جستجو',
                        'cart' => 'سبد خرید',
                        'account' => 'حساب کاربری',
                    ])
                    ->default(ShopMobileNav::DEFAULT_BOTTOM_ITEMS)
                    ->columns(2)
                    ->visible(fn (): bool => SchemaGuard::hasColumn('shop_settings', 'mobile_bottom_nav_items'))
                    ->columnSpanFull(),
                TextInput::make('mobile_search_placeholder')
                    ->label('متن placeholder جستجو (موبایل)')
                    ->maxLength(255)
                    ->placeholder('جستجو در تمام محصولات …')
                    ->helperText('در پنل جستجوی موبایل داخل نوار جستجو نمایش داده می‌شود.')
                    ->visible(fn (): bool => SchemaGuard::hasColumn('shop_settings', 'mobile_search_placeholder'))
                    ->columnSpanFull(),
                Toggle::make('mobile_search_show_popular')
                    ->label('نمایش بخش جستجوهای پرتکرار')
                    ->default(true)
                    ->visible(fn (): bool => SchemaGuard::hasColumn('shop_settings', 'mobile_search_show_popular'))
                    ->columnSpanFull(),
                TextInput::make('mobile_search_popular_title')
                    ->label('عنوان بخش جستجوهای پرتکرار')
                    ->default('جستجوهای پر تکرار')
                    ->maxLength(120)
                    ->visible(fn (): bool => SchemaGuard::hasColumn('shop_settings', 'mobile_search_popular_title'))
                    ->columnSpanFull(),
                TagsInput::make('mobile_search_suggestions')
                    ->label('عبارت‌های جستجوی پرتکرار')
                    ->placeholder('عبارت جدید')
                    ->default(MobileSearchHub::defaultPopularTerms())
                    ->splitKeys(['Tab', ','])
                    ->helperText('هر برچسب یک کلیک سریع در پنل جستجو است. خالی بماند = لیست پیش‌فرض.')
                    ->visible(fn (): bool => SchemaGuard::hasColumn('shop_settings', 'mobile_search_suggestions'))
                    ->columnSpanFull(),
                Toggle::make('mobile_search_show_categories')
                    ->label('نمایش گرید دسته‌بندی در پنل جستجو')
                    ->default(true)
                    ->visible(fn (): bool => SchemaGuard::hasColumn('shop_settings', 'mobile_search_show_categories'))
                    ->columnSpanFull(),
                TextInput::make('mobile_search_categories_title')
                    ->label('عنوان بخش دسته‌بندی‌ها')
                    ->default('دسته‌بندی‌ها')
                    ->maxLength(120)
                    ->visible(fn (): bool => SchemaGuard::hasColumn('shop_settings', 'mobile_search_categories_title'))
                    ->columnSpanFull(),
                TextInput::make('mobile_search_category_limit')
                    ->label('تعداد دسته در پنل جستجو')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(24)
                    ->default(12)
                    ->visible(fn (): bool => SchemaGuard::hasColumn('shop_settings', 'mobile_search_category_limit')),
                Toggle::make('mobile_search_promo_enabled')
                    ->label('نمایش بنر تبلیغاتی در پنل جستجو')
                    ->default(true)
                    ->visible(fn (): bool => SchemaGuard::hasColumn('shop_settings', 'mobile_search_promo_enabled'))
                    ->columnSpanFull(),
                TextInput::make('mobile_search_promo_badge')
                    ->label('برچسب بالای بنر (مثلاً فروش ویژه)')
                    ->default('فروش ویژه')
                    ->maxLength(80)
                    ->visible(fn (): bool => SchemaGuard::hasColumn('shop_settings', 'mobile_search_promo_badge')),
                Textarea::make('mobile_search_promo_title')
                    ->label('متن اصلی بنر')
                    ->rows(2)
                    ->placeholder('تخفیف‌های شگفت‌انگیز …')
                    ->visible(fn (): bool => SchemaGuard::hasColumn('shop_settings', 'mobile_search_promo_title'))
                    ->columnSpanFull(),
                TextInput::make('mobile_search_promo_cta')
                    ->label('متن دکمه بنر')
                    ->default('مشاهده کالاها')
                    ->maxLength(80)
                    ->visible(fn (): bool => SchemaGuard::hasColumn('shop_settings', 'mobile_search_promo_cta')),
                TextInput::make('mobile_search_promo_url')
                    ->label('لینک بنر')
                    ->placeholder('/products?sort=price_desc')
                    ->helperText('مسیر نسبی یا آدرس کامل؛ خالی = صفحه محصولات با مرتب‌سازی تخفیف.')
                    ->maxLength(500)
                    ->visible(fn (): bool => SchemaGuard::hasColumn('shop_settings', 'mobile_search_promo_url'))
                    ->columnSpanFull(),
                Toggle::make('maintenance_enabled')->label('حالت در دست تعمیر')->columnSpanFull(),
                Textarea::make('maintenance_message')
                    ->label('پیام صفحه تعمیر')
                    ->rows(3)
                    ->columnSpanFull()
                    ->helperText('وقتی حالت تعمیر روشن است، مشتریان این متن را می‌بینند؛ کاربران ادمین همچنان به فروشگاه دسترسی دارند.'),
                Section::make('تنظیمات پیامک (IPPanel)')
                    ->description('ورود با OTP، تأیید پرداخت سفارش و اعلان ارسال. پترن‌ها باید در پنل IPPanel تأیید شده باشند (docs.ippanel.com). اگر پترن خالی باشد، متن ساده (webservice) ارسال می‌شود.')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->columns(2)
                    ->visible(fn (): bool => static::smsSettingsReady())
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
                            ->label('شماره خط ارسال')
                            ->placeholder('+983000xxxx')
                            ->maxLength(30),
                        TextInput::make('sms_ippanel_api_key')
                            ->label('کلید API')
                            ->password()
                            ->revealable()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText('برای تغییر ندادن کلید فعلی، این فیلد را خالی بگذارید.'),
                        TextInput::make('sms_ippanel_base_url')
                            ->label('آدرس API (اختیاری)')
                            ->placeholder('https://edge.ippanel.com/v1/api')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Toggle::make('sms_otp_enabled')
                            ->label('ارسال OTP ورود مشتری')
                            ->default(true)
                            ->columnSpanFull(),
                        TextInput::make('sms_otp_pattern_code')
                            ->label('کد پترن OTP')
                            ->maxLength(80),
                        TextInput::make('sms_otp_pattern_param')
                            ->label('نام متغیر پترن OTP')
                            ->default('code')
                            ->maxLength(40)
                            ->helperText('مثال: code یا verification-code مطابق پنل IPPanel'),
                        Toggle::make('sms_order_paid_enabled')
                            ->label('پیامک پرداخت موفق سفارش')
                            ->default(true)
                            ->columnSpanFull(),
                        TextInput::make('sms_order_paid_pattern_code')
                            ->label('کد پترن پرداخت موفق')
                            ->maxLength(80),
                        TextInput::make('sms_order_paid_param_order')
                            ->label('نام متغیر شماره سفارش در پترن')
                            ->default('order_number')
                            ->maxLength(40),
                        TextInput::make('sms_order_paid_param_amount')
                            ->label('نام متغیر مبلغ در پترن')
                            ->default('amount')
                            ->maxLength(40),
                        Toggle::make('sms_order_shipped_enabled')
                            ->label('پیامک ارسال سفارش')
                            ->default(true)
                            ->columnSpanFull(),
                        TextInput::make('sms_order_shipped_pattern_code')
                            ->label('کد پترن ارسال سفارش')
                            ->maxLength(80),
                        TextInput::make('sms_order_shipped_param_order')
                            ->label('نام متغیر شماره سفارش (ارسال)')
                            ->default('order_number')
                            ->maxLength(40)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('ذخیره تنظیمات')
                            ->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        try {
            $state = $this->form->getState();
            foreach (array_keys($state) as $key) {
                if (! SchemaGuard::hasColumn('shop_settings', $key)) {
                    unset($state[$key]);
                }
            }

            if (($state['sms_driver'] ?? '') === '') {
                $state['sms_driver'] = null;
            }
            $setting = ShopSetting::current();
            if (! $setting->exists) {
                $setting = new ShopSetting;
            }
            $setting->fill($state);
            $setting->save();
        } catch (\Throwable $e) {
            $hint = str_contains($e->getMessage(), 'Permission denied') || str_contains($e->getMessage(), 'UnableToCreateDirectory')
                ? 'مجوز نوشتن روی دیسک آپلود نیست. روی سرور: php artisan baharfc:ensure-storage — یا chown www-data برای مسیر FILESYSTEM_PUBLIC_ROOT (مثلاً /data/baharfc/storage/app/public).'
                : null;

            Notification::make()
                ->title('ذخیره ناموفق')
                ->body(trim($hint ?: 'خطا در ذخیرهٔ تنظیمات. جزئیات در آرشیو خطاها.'))
                ->danger()
                ->send();

            report($e);

            return;
        }

        ShopSetting::clearCache();

        Notification::make()
            ->title('تنظیمات سایت ذخیره شد')
            ->success()
            ->send();
    }
}
