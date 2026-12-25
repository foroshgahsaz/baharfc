<?php

namespace App\Filament\RichEditor\Plugins;

use App\Filament\RichEditor\Actions\ShopFontSizeAction;
use App\Filament\RichEditor\TipTapExtensions\ShopFontSizeExtension;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\Plugins\Contracts\RichContentPlugin;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Icons\Heroicon;
use Tiptap\Core\Extension;

class ShopFontSizePlugin implements RichContentPlugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * @return array<Extension>
     */
    public function getTipTapPhpExtensions(): array
    {
        return [
            app(ShopFontSizeExtension::class),
        ];
    }

    /**
     * @return array<string>
     */
    public function getTipTapJsExtensions(): array
    {
        return [
            FilamentAsset::getScriptSrc('rich-content-plugins/shop-font-size'),
        ];
    }

    /**
     * @return array<RichEditorTool>
     */
    public function getEditorTools(): array
    {
        return [
            RichEditorTool::make('fontSize')
                ->label('اندازه متن')
                ->icon(Heroicon::OutlinedBarsArrowUp)
                ->action(arguments: '{ size: $getEditor().getAttributes(\'shopFontSize\')?.size ?? null }'),
        ];
    }

    /**
     * @return array<Action>
     */
    public function getEditorActions(): array
    {
        return [
            ShopFontSizeAction::make(),
        ];
    }
}
