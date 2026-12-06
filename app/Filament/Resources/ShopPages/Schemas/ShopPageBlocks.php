<?php

namespace App\Filament\Resources\ShopPages\Schemas;

use App\Enums\HomeCarouselStyle;
use App\Enums\ShopPageProductSource;
use App\Filament\Forms\Components\MediaPicker;
use App\Models\Category;
use App\Models\Product;
use App\Support\ShopPageBlockSpacing;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

class ShopPageBlocks
{
    public static function builder(string $statePath = 'blocks'): Builder
    {
        return Builder::make($statePath)
            ->hiddenLabel()
            ->addActionLabel('افزودن ویجت')
            ->addBetweenActionLabel('افزودن ویجت این‌جا')
            ->addActionAlignment(Alignment::Center)
            ->blockNumbers(false)
            ->blockIcons()
            ->collapsible()
            ->blockPickerColumns(3)
            ->blockPickerWidth(Width::FiveExtraLarge)
            ->editAction(fn (Action $action) => $action
                ->modalHeading('تنظیمات ویجت')
                ->modalWidth(Width::ThreeExtraLarge)
                ->modalSubmitActionLabel('ذخیره'))
            ->columnSpanFull()
            ->blocks([
                'صفحه اصلی و محتوا' => [
                    Block::make('hero_banners')
                        ->label('اسلایدر هیرو')
                        ->icon(Heroicon::OutlinedPhoto)
                        ->schema([
                            Select::make('source')
                                ->label('منبع اسلایدها')
                                ->options([
                                    'admin_banners' => 'اسلایدر پنل (بازاریابی → اسلایدر)',
                                    'manual' => 'اسلایدهای دستی',
                                ])
                                ->default('admin_banners')
                                ->live()
                                ->native(false),
                            TextInput::make('limit')
                                ->label('حداکثر تعداد')
                                ->numeric()
                                ->default(8)
                                ->minValue(1)
                                ->maxValue(12)
                                ->visible(fn (Get $get): bool => $get('source') === 'admin_banners'),
                            Repeater::make('slides')
                                ->label('اسلایدها')
                                ->schema(self::manualSlideFields())
                                ->visible(fn (Get $get): bool => $get('source') === 'manual')
                                ->collapsible()
                                ->addActionLabel('افزودن اسلاید')
                                ->defaultItems(0),
                            ...self::spacingSection(),
                        ]),
                    Block::make('category_carousel')
                        ->label('کاروسل دسته‌بندی')
                        ->icon(Heroicon::OutlinedSquares2x2)
                        ->schema([
                            Select::make('mode')
                                ->label('منبع دسته‌ها')
                                ->options([
                                    'show_on_home' => 'دسته‌های «نمایش در صفحه اصلی»',
                                    'selected' => 'انتخاب دستی',
                                ])
                                ->default('show_on_home')
                                ->live()
                                ->native(false),
                            Select::make('category_ids')
                                ->label('دسته‌ها')
                                ->options(fn () => Category::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                ->multiple()
                                ->searchable()
                                ->visible(fn (Get $get): bool => $get('mode') === 'selected'),
                            TextInput::make('limit')
                                ->label('حداکثر تعداد')
                                ->numeric()
                                ->default(24)
                                ->minValue(1)
                                ->maxValue(32),
                            ...self::spacingSection(),
                        ]),
                    Block::make('special_deals')
                        ->label('پیشنهاد شگفت‌انگیز')
                        ->icon(Heroicon::OutlinedSparkles)
                        ->schema([
                            TextInput::make('title')
                                ->label('عنوان (اختیاری)')
                                ->maxLength(120),
                            TextInput::make('limit')
                                ->label('تعداد محصول')
                                ->numeric()
                                ->default(12)
                                ->minValue(1)
                                ->maxValue(24),
                            ...self::spacingSection(),
                        ]),
                    Block::make('product_carousel')
                        ->label('کاروسل محصول')
                        ->icon(Heroicon::OutlinedShoppingBag)
                        ->schema([
                            ...self::productBlockFields(includeStyle: true),
                            ...self::spacingSection(),
                        ]),
                    Block::make('product_grid')
                        ->label('شبکه محصول')
                        ->icon(Heroicon::OutlinedRectangleGroup)
                        ->schema([
                            ...self::productBlockFields(includeStyle: false),
                            Select::make('columns')
                                ->label('تعداد ستون (دسکتاپ)')
                                ->options(['2' => '۲', '3' => '۳', '4' => '۴'])
                                ->default('4')
                                ->native(false),
                            ...self::spacingSection(),
                        ]),
                    Block::make('rich_text')
                        ->label('متن و HTML')
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->schema([
                            TextInput::make('heading')
                                ->label('عنوان')
                                ->maxLength(200),
                            RichEditor::make('body')
                                ->label('متن')
                                ->columnSpanFull()
                                ->fileAttachmentsDisk('public')
                                ->fileAttachmentsDirectory('editor-uploads')
                                ->fileAttachmentsVisibility('public'),
                            ...self::spacingSection(),
                        ]),
                    Block::make('newsletter')
                        ->label('خبرنامه')
                        ->icon(Heroicon::OutlinedEnvelope)
                        ->schema([
                            TextInput::make('heading')->label('عنوان')->default('عضویت در خبرنامه'),
                            Textarea::make('subheading')->label('توضیح کوتاه')->rows(2),
                            ...self::spacingSection(),
                        ]),
                    Block::make('image_banner')
                        ->label('بنر تصویری')
                        ->icon(Heroicon::OutlinedPhoto)
                        ->schema([
                            MediaPicker::make('image_path')
                                ->label('تصویر')
                                ->imagesOnly()
                                ->columnSpanFull(),
                            TextInput::make('image_url')->label('یا آدرس تصویر')->url(),
                            TextInput::make('link_url')->label('لینک')->url(),
                            TextInput::make('alt')->label('متن جایگزین تصویر'),
                            ...self::spacingSection(),
                        ]),
                ],
                'صفحه دسته' => [
                    Block::make('category_header')
                        ->label('سرصفحه دسته (مسیر + عنوان)')
                        ->icon(Heroicon::OutlinedBars3BottomLeft)
                        ->schema([
                            Toggle::make('show_count')->label('نمایش تعداد محصول')->default(true),
                            ...self::spacingSection(),
                        ]),
                    Block::make('catalog_listing')
                        ->label('لیست محصولات + فیلتر')
                        ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                        ->schema([
                            Toggle::make('show_seo_description')
                                ->label('نمایش توضیحات SEO دسته پایین لیست')
                                ->default(true),
                            ...self::spacingSection(),
                        ]),
                    Block::make('products_catalog_listing')
                        ->label('لیست همه محصولات + فیلتر')
                        ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                        ->schema([
                            ...self::spacingSection(),
                        ]),
                ],
                'بلاگ و تماس' => [
                    Block::make('blog_header')
                        ->label('سرصفحه بلاگ')
                        ->icon(Heroicon::OutlinedNewspaper)
                        ->schema([
                            TextInput::make('heading')->label('عنوان')->default('بلاگ'),
                            TextInput::make('subheading')->label('توضیح کوتاه'),
                            ...self::spacingSection(),
                        ]),
                    Block::make('blog_listing')
                        ->label('لیست مطالب بلاگ + سایدبار')
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->schema([
                            Toggle::make('show_featured')->label('نمایش بخش مطالب ویژه')->default(true),
                            ...self::spacingSection(),
                        ]),
                    Block::make('contact_form')
                        ->label('فرم تماس')
                        ->icon(Heroicon::OutlinedEnvelope)
                        ->schema([
                            TextInput::make('heading')->label('عنوان بالای فرم (اختیاری)'),
                            ...self::spacingSection(),
                        ]),
                ],
            ]);
    }

    /**
     * @return list<\Filament\Forms\Components\Component|\Filament\Schemas\Components\Component>
     */
    private static function spacingSection(): array
    {
        return [
            Section::make('فاصله و استایل')
                ->collapsed()
                ->schema(ShopPageBlockSpacing::fields())
                ->columns(2),
        ];
    }

    /**
     * @return list<\Filament\Forms\Components\Component>
     */
    private static function manualSlideFields(): array
    {
        return [
            TextInput::make('title')->label('عنوان (اختیاری)'),
            MediaPicker::make('image_path')->label('تصویر')->imagesOnly()->columnSpanFull(),
            TextInput::make('image_url')->label('یا آدرس تصویر')->url(),
            TextInput::make('link_url')->label('لینک کلیک')->url(),
        ];
    }

    /**
     * @return list<\Filament\Forms\Components\Component>
     */
    private static function productBlockFields(bool $includeStyle): array
    {
        $fields = [
            TextInput::make('title')->label('عنوان')->maxLength(160),
            TextInput::make('subtitle')->label('زیرعنوان')->maxLength(240),
            Select::make('source')
                ->label('منبع محصولات')
                ->options(ShopPageProductSource::options())
                ->default(ShopPageProductSource::Category->value)
                ->live()
                ->native(false),
            Select::make('category_id')
                ->label('دسته')
                ->options(fn () => Category::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                ->searchable()
                ->visible(fn (Get $get): bool => $get('source') === ShopPageProductSource::Category->value)
                ->required(fn (Get $get): bool => $get('source') === ShopPageProductSource::Category->value),
            Select::make('product_ids')
                ->label('محصولات')
                ->multiple()
                ->searchable()
                ->getSearchResultsUsing(function (string $search): array {
                    return Product::query()
                        ->where('is_active', true)
                        ->where('name', 'like', '%'.$search.'%')
                        ->orderBy('name')
                        ->limit(40)
                        ->pluck('name', 'id')
                        ->all();
                })
                ->getOptionLabelsUsing(function (array $values): array {
                    return Product::query()
                        ->whereIn('id', $values)
                        ->pluck('name', 'id')
                        ->all();
                })
                ->visible(fn (Get $get): bool => $get('source') === ShopPageProductSource::Manual->value),
            TextInput::make('limit')
                ->label('تعداد')
                ->numeric()
                ->default(8)
                ->minValue(1)
                ->maxValue(24)
                ->visible(fn (Get $get): bool => $get('source') !== ShopPageProductSource::Manual->value),
            TextInput::make('more_label')->label('متن دکمه بیشتر')->default('محصولات بیشتر'),
            TextInput::make('more_url')->label('لینک دکمه بیشتر')->url(),
        ];

        if ($includeStyle) {
            array_splice($fields, 2, 0, [
                Select::make('style')
                    ->label('استایل کاروسل')
                    ->options(HomeCarouselStyle::options())
                    ->default(HomeCarouselStyle::Style1->value)
                    ->native(false),
            ]);
        }

        return $fields;
    }

    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public static function starterHomeBlocks(): array
    {
        return [
            ['type' => 'hero_banners', 'data' => ['source' => 'admin_banners', 'limit' => 8]],
            ['type' => 'category_carousel', 'data' => ['mode' => 'show_on_home', 'limit' => 24]],
            ['type' => 'special_deals', 'data' => ['limit' => 12]],
            ['type' => 'product_grid', 'data' => [
                'title' => 'محصولات ویژه',
                'source' => ShopPageProductSource::Featured->value,
                'limit' => 8,
                'columns' => '4',
            ]],
            ['type' => 'newsletter', 'data' => []],
        ];
    }

    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public static function starterCategoryBlocks(): array
    {
        return [
            ['type' => 'category_header', 'data' => ['show_count' => true]],
            ['type' => 'catalog_listing', 'data' => ['show_seo_description' => true]],
        ];
    }

    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public static function starterBlogIndexBlocks(): array
    {
        return [
            ['type' => 'blog_header', 'data' => ['heading' => 'بلاگ', 'subheading' => 'مقالات و راهنماهای فروشگاه']],
            ['type' => 'blog_listing', 'data' => ['show_featured' => true]],
        ];
    }

    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public static function starterProductsIndexBlocks(): array
    {
        return [
            ['type' => 'rich_text', 'data' => ['heading' => 'فروشگاه', 'body' => '']],
            ['type' => 'products_catalog_listing', 'data' => []],
        ];
    }

    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public static function starterContactBlocks(): array
    {
        return [
            ['type' => 'rich_text', 'data' => ['heading' => 'تماس با ما', 'body' => '']],
            ['type' => 'contact_form', 'data' => []],
        ];
    }
}