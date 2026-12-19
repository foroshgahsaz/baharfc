<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\ChecksAdminPageAccess;
use App\Filament\Schemas\ShopSmsSettingsSchema;
use App\Models\ShopSetting;
use App\Services\Ippanel\IppanelEdgeClient;
use App\Support\PhoneNumber;
use App\Support\SchemaGuard;
use App\Support\ShopSmsConfig;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SmsSettings extends Page implements HasSchemas
{
    use ChecksAdminPageAccess;
    use InteractsWithSchemas;

    protected static function adminPagePermission(): string
    {
        return 'settings.sms';
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'تنظیمات پیامک';

    protected static ?string $title = 'تنظیمات پیامک';

    protected static string|UnitEnum|null $navigationGroup = 'تنظیمات';

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'sms-settings';

    public static function shouldRegisterNavigation(): bool
    {
        return parent::shouldRegisterNavigation() && ShopSmsSettingsSchema::tableReady();
    }

    public static function canAccess(): bool
    {
        return parent::canAccess() && ShopSmsSettingsSchema::tableReady();
    }

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected function getHeaderActions(): array
    {
        return [
            Action::make('fetchIppanelLines')
                ->label('دریافت خطوط مجاز IPPanel')
                ->icon(Heroicon::OutlinedArrowPath)
                ->action(function (IppanelEdgeClient $edge): void {
                    ShopSmsConfig::forget();

                    $config = ShopSmsConfig::resolve();

                    if (! filled($config->apiKey)) {
                        Notification::make()
                            ->title('کلید API تنظیم نشده')
                            ->body('کلید API را در همین فرم یا در .env (IPPANEL_API_KEY) وارد کنید.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $lines = $edge->listAuthorizedLines($config, useCache: false);

                    if ($lines === []) {
                        Notification::make()
                            ->title('خطی دریافت نشد')
                            ->body('کلید API، آدرس API، یا دسترسی حساب را در IPPanel بررسی کنید (Developers > Access Keys).')
                            ->warning()
                            ->send();

                        return;
                    }

                    $configured = PhoneNumber::normalizeIppanelLine((string) ($this->data['sms_ippanel_from_number'] ?? ''));
                    $body = implode("\n", $lines);

                    if ($configured !== null && ! in_array($configured, $lines, true)) {
                        Notification::make()
                            ->title('خطوط مجاز (خط فعلی شما در لیست نیست)')
                            ->body($body."\n\nخط ذخیره‌شده: ".$configured)
                            ->warning()
                            ->persistent()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title('خطوط مجاز IPPanel')
                        ->body($body)
                        ->success()
                        ->persistent()
                        ->send();
                }),
        ];
    }

    public function mount(): void
    {
        $current = ShopSetting::current()->only(ShopSmsSettingsSchema::fieldKeys());

        foreach (array_keys($current) as $key) {
            if (! SchemaGuard::hasColumn('shop_settings', $key)) {
                unset($current[$key]);
            }
        }

        unset($current['sms_ippanel_api_key']);

        $this->form->fill($current);
    }

    public function form(Schema $schema): Schema
    {
        return ShopSmsSettingsSchema::configure(
            $schema->statePath('data'),
        );
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('sms-settings-form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('ذخیره تنظیمات پیامک')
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
                if (! in_array($key, ShopSmsSettingsSchema::fieldKeys(), true)
                    || ! SchemaGuard::hasColumn('shop_settings', $key)) {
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
            Notification::make()
                ->title('ذخیره ناموفق')
                ->body('خطا در ذخیرهٔ تنظیمات پیامک. جزئیات در آرشیو خطاها.')
                ->danger()
                ->send();

            report($e);

            return;
        }

        ShopSetting::clearCache();

        Notification::make()
            ->title('تنظیمات پیامک ذخیره شد')
            ->success()
            ->send();
    }
}
