<?php

namespace App\Filament\Support;

use App\Filament\Forms\Components\MediaPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

class SeoFormSchema
{
    /** @return array<int, Section> */
    public static function productSection(): array
    {
        return [
            self::yoastSection(primaryTitleKey: 'name', contentKey: 'description', shortKey: 'short_description'),
        ];
    }

    /**
     * @param  'title'|'name'  $primaryTitleKey
     * @return array<int, Section>
     */
    public static function contentSection(
        string $primaryTitleKey = 'title',
        string $contentKey = 'body',
        ?string $shortKey = 'excerpt',
    ): array {
        return [
            self::yoastSection(primaryTitleKey: $primaryTitleKey, contentKey: $contentKey, shortKey: $shortKey),
        ];
    }

    /**
     * @param  'title'|'name'  $primaryTitleKey
     */
    protected static function yoastSection(
        string $primaryTitleKey,
        string $contentKey,
        ?string $shortKey,
    ): Section {
        $shellKeys = [
            'primary_title_key' => $primaryTitleKey,
            'content_key' => $contentKey,
            'short_key' => $shortKey,
        ];

        return Section::make('سئو')
            ->description('SEO Studio — تحلیل، گوگل، شبکه‌های اجتماعی، پیشرفته.')
            ->icon('heroicon-o-magnifying-glass')
            ->schema([
                ViewField::make('_seo_studio_shell_start')
                    ->view('filament.components.seo-studio-form-start')
                    ->viewData($shellKeys)
                    ->dehydrated(false)
                    ->columnSpanFull(),
                Tabs::make('seo_yoast_tabs')
                    ->tabs([
                        Tab::make('تحلیل سئو')
                            ->icon('heroicon-m-chart-bar')
                            ->schema([
                                ViewField::make('_seo_section_analysis')
                                    ->view('filament.components.seo-studio-section-analysis')
                                    ->dehydrated(false)
                                    ->columnSpanFull(),
                                TextInput::make('focus_keyword')
                                    ->label('کلمهٔ کلیدی تمرکز')
                                    ->maxLength(120)
                                    ->columnSpanFull()
                                    ->live(debounce: 500)
                                    ->helperText('۲–۴ واژهٔ اصلی این صفحه؛ چراغ‌های سئو به آن وابسته‌اند.'),
                                TextInput::make('meta_keywords')
                                    ->label('کلمات کلیدی مرتبط')
                                    ->maxLength(255)
                                    ->helperText('با ویرگول جدا کنید.')
                                    ->live(debounce: 750)
                                    ->columnSpanFull(),
                                self::analysisView($primaryTitleKey, $contentKey, $shortKey),
                            ]),
                        Tab::make('نمایش در گوگل')
                            ->icon('heroicon-m-globe-alt')
                            ->schema([
                                ViewField::make('_seo_section_google')
                                    ->view('filament.components.seo-studio-section-google')
                                    ->dehydrated(false)
                                    ->columnSpanFull(),
                                ...self::snippetFields(),
                                ViewField::make('_seo_google_preview')
                                    ->view('filament.components.seo-google-preview')
                                    ->viewData([
                                        'primary_title_key' => $primaryTitleKey,
                                    ])
                                    ->dehydrated(false)
                                    ->columnSpanFull(),
                            ]),
                        Tab::make('شبکه‌های اجتماعی')
                            ->icon('heroicon-m-share')
                            ->schema([
                                ViewField::make('_seo_section_social')
                                    ->view('filament.components.seo-studio-section-social')
                                    ->dehydrated(false)
                                    ->columnSpanFull(),
                                ...self::socialFields(),
                            ]),
                        Tab::make('پیشرفته')
                            ->icon('heroicon-m-cog-6-tooth')
                            ->schema([
                                ViewField::make('_seo_section_advanced')
                                    ->view('filament.components.seo-studio-section-advanced')
                                    ->dehydrated(false)
                                    ->columnSpanFull(),
                                ...self::technicalFields(),
                            ]),
                    ])
                    ->columnSpanFull()
                    ->persistTabInQueryString(false),
                ViewField::make('_seo_studio_shell_end')
                    ->view('filament.components.seo-studio-form-end')
                    ->dehydrated(false)
                    ->columnSpanFull(),
            ])
            ->columns(1)
            ->collapsible()
            ->columnSpanFull();
    }

    /** @return array<int, TextInput|Textarea> */
    protected static function snippetFields(): array
    {
        return [
            TextInput::make('meta_title')
                ->label('عنوان سئو (Title)')
                ->maxLength(70)
                ->helperText('حدود ۴۰–۷۰ کاراکتر؛ اگر خالی باشد از عنوان اصلی استفاده می‌شود.')
                ->live(debounce: 600),
            Textarea::make('meta_description')
                ->label('توضیحات متا')
                ->maxLength(500)
                ->rows(3)
                ->helperText('حدود ۱۲۰–۱۶۰ کاراکتر برای نتایج.')
                ->live(debounce: 600)
                ->columnSpanFull(),
        ];
    }

    /** @return array<int, TextInput|Textarea|MediaPicker> */
    protected static function socialFields(): array
    {
        return [
            TextInput::make('og_title')
                ->label('عنوان اشتراک‌گذاری')
                ->maxLength(70)
                ->live(debounce: 600),
            Textarea::make('og_description')
                ->label('توضیح اشتراک‌گذاری')
                ->maxLength(200)
                ->rows(2)
                ->live(debounce: 600)
                ->columnSpanFull(),
            MediaPicker::make('og_image')
                ->label('تصویر شبکه‌های اجتماعی (OG)')
                ->imagesOnly()
                ->columnSpanFull(),
        ];
    }

    /** @return array<int, TextInput|Select> */
    protected static function technicalFields(): array
    {
        return [
            TextInput::make('canonical_url')
                ->label('نشانی Canonical')
                ->maxLength(500)
                ->helperText('اختیاری؛ اگر خالی باشد از URL پیش‌فرض صفحه استفاده می‌شود.')
                ->live(debounce: 600)
                ->columnSpanFull(),
            Select::make('robots')
                ->label('دستور Robots')
                ->options([
                    'index,follow' => 'Index, Follow',
                    'index,nofollow' => 'Index, NoFollow',
                    'noindex,follow' => 'NoIndex, Follow',
                    'noindex,nofollow' => 'NoIndex, NoFollow',
                ])
                ->default('index,follow')
                ->live()
                ->dehydrateStateUsing(fn (?string $state): string => filled($state) ? $state : 'index,follow'),
        ];
    }

    protected static function analysisView(string $primaryTitleKey, string $contentKey, ?string $shortKey): ViewField
    {
        return ViewField::make('_seo_content_analysis')
            ->view('filament.components.seo-analysis-panel')
            ->viewData([
                'primary_title_key' => $primaryTitleKey,
                'content_key' => $contentKey,
                'short_key' => $shortKey,
            ])
            ->dehydrated(false)
            ->columnSpanFull();
    }
}