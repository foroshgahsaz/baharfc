<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Enums\ShopPageStatus;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Resources\ShopPages\Schemas\ShopPageBlocks;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')->label('نام')->required(),
                TextInput::make('slug')->label('نامک')->required()->unique(ignoreRecord: true),
                Select::make('parent_id')
                    ->label('دسته والد')
                    ->relationship('parent', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
                Textarea::make('description')->label('توضیحات')->columnSpanFull(),
                TextInput::make('meta_title')->label('عنوان SEO'),
                Textarea::make('meta_description')->label('توضیح SEO')->rows(2),
                MediaPicker::make('image_path')->label('تصویر')->imagesOnly()->columnSpanFull(),
                Toggle::make('show_on_home')
                    ->label('نمایش در نوار دسته‌بندی صفحه اصلی')
                    ->default(false)
                    ->columnSpanFull(),
                TextInput::make('home_caption')
                    ->label('برچسب دایره‌ای (اختیاری)')
                    ->helperText('برای خط‌شکست از Enter استفاده کنید؛ خالی = نام دسته')
                    ->maxLength(120)
                    ->columnSpanFull(),
                Toggle::make('is_active')->label('فعال')->default(true),
                Section::make('چینش صفحه این دسته')
                    ->description('از همین‌جا ویجت‌ها را بچینید. برای نمایش در سایت، وضعیت را «منتشر شده» بگذارید و ویجت «لیست محصولات + فیلتر» را اضافه کنید.')
                    ->icon(Heroicon::OutlinedPaintBrush)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('storefront_page_enabled')
                            ->label('صفحه اختصاصی با پیج‌بیلدر برای این دسته')
                            ->live()
                            ->default(false),
                        Select::make('storefront_page_status')
                            ->label('وضعیت صفحه دسته')
                            ->options(ShopPageStatus::options())
                            ->default(ShopPageStatus::Draft->value)
                            ->native(false)
                            ->visible(fn (Get $get): bool => (bool) $get('storefront_page_enabled')),
                        ShopPageBlocks::builder('storefront_page_blocks')
                            ->visible(fn (Get $get): bool => (bool) $get('storefront_page_enabled')),
                    ]),
            ]);
    }
}
