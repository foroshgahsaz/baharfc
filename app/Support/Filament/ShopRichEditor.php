<?php

namespace App\Support\Filament;

use App\Filament\RichEditor\Plugins\ShopFontSizePlugin;
use Filament\Forms\Components\RichEditor;

final class ShopRichEditor
{
    /**
     * Rich editor with image resize, text color, and block/inline size tools for shop content.
     */
    public static function configure(RichEditor $editor): RichEditor
    {
        return $editor
            ->plugins([
                ShopFontSizePlugin::make(),
            ])
            ->resizableImages()
            ->customTextColors()
            ->textColors(self::textColorPalette())
            ->toolbarButtons([
                ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link'],
                ['fontSize', 'textColor'],
                ['alignStart', 'alignCenter', 'alignEnd'],
                ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                [
                    'table',
                    'attachFiles',
                ],
                ['undo', 'redo'],
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function textColorPalette(): array
    {
        return [
            '#171717' => 'مشکی',
            '#525252' => 'خاکستری',
            '#dc2626' => 'قرمز',
            '#ea580c' => 'نارنجی',
            '#ca8a04' => 'طلایی',
            '#16a34a' => 'سبز',
            '#0891b2' => 'فیروزه‌ای',
            '#2563eb' => 'آبی',
            '#7c3aed' => 'بنفش',
            '#db2777' => 'صورتی',
        ];
    }
}
