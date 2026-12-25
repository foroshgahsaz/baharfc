<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\ProductType;
use App\Filament\Forms\Components\MediaPicker;
use App\Filament\Support\SeoFormSchema;
use App\Support\Filament\ShopRichEditor;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make([
                    'default' => 1,
                    'lg' => 3,
                ])
                    ->schema([
                        Group::make()
                            ->schema([
                                Section::make()
                                    ->schema([
                                        TextInput::make('name')
                                            ->label('نام محصول')
                                            ->required()
                                            ->maxLength(255)
                                            ->extraAttributes(['class' => 'wp-product-title-input'])
                                            ->columnSpanFull(),
                                        TextInput::make('slug')
                                            ->label('نامک (پیوند یکتا)')
                                            ->required()
                                            ->maxLength(255)
                                            ->unique(ignoreRecord: true)
                                            ->helperText('مثل وردپرس — در آدرس محصول استفاده می‌شود.')
                                            ->columnSpanFull(),
                                        Textarea::make('short_description')
                                            ->label('توضیح کوتاه')
                                            ->rows(3)
                                            ->columnSpanFull()
                                            ->live(debounce: 800),
                                        ShopRichEditor::configure(
                                            RichEditor::make('description')
                                                ->label('توضیحات محصول'),
                                        )
                                            ->columnSpanFull()
                                            ->live(debounce: 800),
                                    ])
                                    ->columnSpanFull(),
                            ])
                            ->columnSpan(['lg' => 2]),

                        Group::make()
                            ->extraAttributes(['class' => 'wp-product-sidebar'])
                            ->schema([
                                Section::make('انتشار')
                                    ->schema([
                                        Toggle::make('is_active')
                                            ->label('منتشر شده (فعال)')
                                            ->default(true),
                                        Toggle::make('is_featured')
                                            ->label('محصول ویژه'),
                                        TextInput::make('sort_order')
                                            ->label('ترتیب نمایش')
                                            ->numeric()
                                            ->default(0),
                                    ])
                                    ->compact(),

                                Section::make('تصویر محصول')
                                    ->schema([
                                        MediaPicker::make('image_path')
                                            ->label('تصویر شاخص')
                                            ->imagesOnly(),
                                    ])
                                    ->compact(),

                                Section::make('دسته‌بندی محصول')
                                    ->schema([
                                        Select::make('type')
                                            ->label('نوع محصول')
                                            ->options(collect(ProductType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()]))
                                            ->default(ProductType::Simple->value)
                                            ->required()
                                            ->native(false),
                                        Select::make('category_id')
                                            ->label('دستهٔ اصلی')
                                            ->relationship('category', 'name')
                                            ->searchable()
                                            ->preload(),
                                        Select::make('brand_id')
                                            ->label('برند')
                                            ->relationship('brand', 'name')
                                            ->searchable()
                                            ->preload(),
                                    ])
                                    ->compact(),

                                Section::make('قیمت‌گذاری')
                                    ->schema([
                                        TextInput::make('price')
                                            ->label('قیمت عادی (تومان)')
                                            ->numeric()
                                            ->required()
                                            ->minValue(0),
                                        TextInput::make('compare_at_price')
                                            ->label('قیمت قبل از تخفیف')
                                            ->numeric()
                                            ->minValue(0),
                                    ])
                                    ->compact(),
                            ])
                            ->columnSpan(['lg' => 1]),
                    ])
                    ->columnSpanFull()
                    ->extraAttributes(['class' => 'wp-product-editor-grid']),

                ...SeoFormSchema::productSection(),
            ]);
    }
}
