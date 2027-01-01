<?php

namespace App\Filament\Resources\ShopPages\Schemas;

use App\Enums\HomeCarouselStyle;
use App\Enums\ShopPageProductSource;
use App\Filament\Forms\Components\MediaPicker;
use App\Models\Category;
use App\Models\Product;
use App\Support\Filament\ShopRichEditor;
use App\Support\Shop\ShopPageBlockCatalog;
use App\Support\ShopPageBlockSpacing;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Component;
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
use Illuminate\Contracts\Support\Htmlable;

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
            ->blockLabels()
            ->blockPreviews()
            ->searchable()
            ->searchPrompt('جستجوی ویجت (اسلایدر، محصول، بلاگ…)…')
            ->cloneable()
            ->collapsible()
            ->blockPickerColumns(2)
            ->blockPickerWidth(Width::FiveExtraLarge)
            ->extraAttributes(['class' => 'spb-builder'])
            ->editAction(fn (Action $action) => $action
                ->modalHeading('تنظیمات ویجت')
                ->modalWidth(Width::ThreeExtraLarge)
                ->modalSubmitActionLabel('ذخیره')
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal))
            ->columnSpanFull()
            ->blocks([
                'صفحه اصلی و محتوا' => [
                    self::widget('hero_banners', 'اسلایدر هیرو', Heroicon::OutlinedPhoto, [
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
                    self::widget('category_carousel', 'کاروسل دسته‌بندی', Heroicon::OutlinedSquares2x2, [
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
                    self::widget('special_deals', 'پیشنهاد شگفت‌انگیز', Heroicon::OutlinedSparkles, [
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
                    self::widget('product_carousel', 'کاروسل محصول', Heroicon::OutlinedShoppingBag, [
                        ...self::productBlockFields(includeStyle: true),
                        ...self::spacingSection(),
                    ]),
                    self::widget('product_grid', 'شبکه محصول', Heroicon::OutlinedRectangleGroup, [
                        ...self::productBlockFields(includeStyle: false),
                        Select::make('columns')
                            ->label('تعداد ستون (دسکتاپ)')
                            ->options(['2' => '۲', '3' => '۳', '4' => '۴'])
                            ->default('4')
                            ->native(false),
                        ...self::spacingSection(),
                    ]),
                    self::widget('rich_text', 'متن و HTML', Heroicon::OutlinedDocumentText, [
                        TextInput::make('heading')
                            ->label('عنوان')
                            ->maxLength(200),
                        ShopRichEditor::configure(
                            RichEditor::make('body')
                                ->label('متن')
                                ->fileAttachmentsDisk('public')
                                ->fileAttachmentsDirectory('editor-uploads')
                                ->fileAttachmentsVisibility('public'),
                        )->columnSpanFull(),
                        ...self::spacingSection(),
                    ]),
                    self::widget('newsletter', 'خبرنامه', Heroicon::OutlinedEnvelope, [
                        TextInput::make('heading')->label('عنوان')->default('عضویت در خبرنامه'),
                        Textarea::make('subheading')->label('توضیح کوتاه')->rows(2),
                        ...self::spacingSection(),
                    ]),
                    self::widget('blog_posts', 'آخرین مقالات بلاگ', Heroicon::OutlinedNewspaper, [
                        TextInput::make('title')
                            ->label('عنوان')
                            ->default('آخرین مقالات')
                            ->maxLength(160),
                        TextInput::make('subtitle')
                            ->label('زیرعنوان')
                            ->maxLength(240),
                        TextInput::make('limit')
                            ->label('تعداد مقالات')
                            ->numeric()
                            ->default(6)
                            ->minValue(1)
                            ->maxValue(12),
                        Select::make('columns')
                            ->label('تعداد ستون (دسکتاپ)')
                            ->options(['2' => '۲', '3' => '۳', '4' => '۴'])
                            ->default('3')
                            ->native(false),
                        TextInput::make('more_label')->label('متن دکمه بیشتر')->default('مشاهده همه'),
                        TextInput::make('more_url')->label('لینک دکمه بیشتر')->url()->placeholder(route('blog.index')),
                        ...self::spacingSection(),
                    ]),
                    self::widget('image_banner', 'بنر تصویری', Heroicon::OutlinedPhoto, [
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
                    self::widget('category_header', 'سرصفحه دسته (مسیر + عنوان)', Heroicon::OutlinedBars3BottomLeft, [
                        Toggle::make('show_count')->label('نمایش تعداد محصول')->default(true),
                        ...self::spacingSection(),
                    ]),
                    self::widget('catalog_listing', 'لیست محصولات + فیلتر', Heroicon::OutlinedAdjustmentsHorizontal, [
                        Toggle::make('show_seo_description')
                            ->label('نمایش توضیحات SEO دسته پایین لیست')
                            ->default(true),
                        ...self::spacingSection(),
                    ]),
                    self::widget('products_catalog_listing', 'لیست همه محصولات + فیلتر', Heroicon::OutlinedAdjustmentsHorizontal, [
                        ...self::spacingSection(),
                    ]),
                ],
                'بلاگ و تماس' => [
                    self::widget('blog_header', 'سرصفحه بلاگ', Heroicon::OutlinedNewspaper, [
                        TextInput::make('heading')->label('عنوان')->default('بلاگ'),
                        TextInput::make('subheading')->label('توضیح کوتاه'),
                        ...self::spacingSection(),
                    ]),
                    self::widget('blog_listing', 'لیست مطالب بلاگ + سایدبار', Heroicon::OutlinedDocumentText, [
                        Toggle::make('show_featured')->label('نمایش بخش مطالب ویژه')->default(true),
                        ...self::spacingSection(),
                    ]),
                    self::widget('contact_form', 'فرم تماس', Heroicon::OutlinedEnvelope, [
                        TextInput::make('heading')->label('عنوان بالای فرم (اختیاری)'),
                        ...self::spacingSection(),
                    ]),
                ],
            ]);
    }

    /**
     * @param  list<Component|\Filament\Schemas\Components\Component>  $schema
     */
    private static function widget(string $type, string $title, Heroicon $icon, array $schema): Block
    {
        return Block::make($type)
            ->icon($icon)
            ->preview("filament.shop-page-builder.previews.{$type}")
            ->label(function (?array $state) use ($type, $title): string|Htmlable {
                if ($state === null || $state === []) {
                    if ($state === null) {
                        return ShopPageBlockCatalog::pickerLabel($title, $type);
                    }

                    return $title;
                }

                $summary = ShopPageBlockCatalog::summary($type, $state);

                return $summary !== '' ? "{$title} — {$summary}" : $title;
            })
            ->schema($schema);
    }

    /**
     * @return list<Component|\Filament\Schemas\Components\Component>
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
     * @return list<Component>
     */
    private static function manualSlideFields(): array
    {
        return [
            TextInput::make('title')->label('عنوان (اختیاری)'),
            MediaPicker::make('image_path')->label('تصویر (دسکتاپ)')->imagesOnly()->columnSpanFull(),
            TextInput::make('image_url')->label('یا آدرس تصویر دسکتاپ')->url(),
            MediaPicker::make('mobile_image_path')->label('تصویر (موبایل)')->imagesOnly()->columnSpanFull(),
            TextInput::make('mobile_image_url')->label('یا آدرس تصویر موبایل')->url(),
            TextInput::make('link_url')->label('لینک کلیک')->url(),
        ];
    }

    /**
     * @return list<Component>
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
