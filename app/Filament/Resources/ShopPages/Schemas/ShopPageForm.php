<?php

namespace App\Filament\Resources\ShopPages\Schemas;

use App\Enums\ShopPageStatus;
use App\Enums\ShopPageType;
use App\Filament\Forms\Components\JalaliDateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class ShopPageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('شناسنامه صفحه')
                    ->icon(Heroicon::OutlinedDocument)
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('عنوان')
                            ->required()
                            ->maxLength(200)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, ?string $state, callable $set): void {
                                if ($get('type') !== ShopPageType::Static->value) {
                                    return;
                                }
                                if (filled($get('slug'))) {
                                    return;
                                }
                                $set('slug', Str::slug($state ?? '', '-', 'fa'));
                            })
                            ->columnSpanFull(),
                        Select::make('type')
                            ->label('نوع صفحه')
                            ->options(ShopPageType::options())
                            ->required()
                            ->live()
                            ->native(false),
                        Select::make('status')
                            ->label('وضعیت انتشار')
                            ->options(ShopPageStatus::options())
                            ->default(ShopPageStatus::Draft->value)
                            ->required()
                            ->native(false)
                            ->helperText('فقط وضعیت «منتشر شده» روی سایت دیده می‌شود.'),
                        Placeholder::make('publish_hint')
                            ->hiddenLabel()
                            ->content(new HtmlString(
                                '<p class="text-sm text-warning-600 dark:text-warning-400">'.
                                'اگر صفحه روی سایت نیست: وضعیت را <strong>منتشر شده</strong> کنید، حداقل یک ویجت اضافه کنید، و «زمان انتشار» را خالی بگذارید یا تاریخ گذشته بزنید.'.
                                '</p>'
                            ))
                            ->visible(fn (Get $get): bool => $get('status') !== ShopPageStatus::Published->value)
                            ->columnSpanFull(),
                        Toggle::make('is_home')
                            ->label('این صفحه، صفحه اصلی فروشگاه است')
                            ->visible(fn (Get $get): bool => $get('type') === ShopPageType::Home->value)
                            ->default(true),
                        TextInput::make('slug')
                            ->label('نامک URL')
                            ->maxLength(120)
                            ->alphaDash()
                            ->unique(ignoreRecord: true)
                            ->visible(fn (Get $get): bool => $get('type') === ShopPageType::Static->value)
                            ->required(fn (Get $get): bool => $get('type') === ShopPageType::Static->value)
                            ->helperText('آدرس: /page/نامک'),
                        Select::make('category_id')
                            ->label('دسته‌بندی')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->visible(fn (Get $get): bool => $get('type') === ShopPageType::Category->value)
                            ->required(fn (Get $get): bool => $get('type') === ShopPageType::Category->value)
                            ->helperText('هر دسته فقط یک صفحه سفارشی می‌تواند داشته باشد.'),
                        JalaliDateTimePicker::make('published_at')
                            ->label('زمان انتشار (اختیاری)')
                            ->nullable(),
                        Textarea::make('meta_description')
                            ->label('توضیح متا (SEO)')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
                Section::make('چینش صفحه (پیج‌بیلدر)')
                    ->description('مثل المنتور: ویجت اضافه کنید، با درگ‌اند‌دراپ بچینید، روی پیش‌نمایش کلیک کنید تا تنظیمات باز شود. کپی ویجت و جستجو در فهرست ویجت‌ها هم فعال است.')
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->extraAttributes(['class' => 'spb-builder-section'])
                    ->schema([
                        ShopPageBlocks::builder(),
                    ]),
            ]);
    }
}
