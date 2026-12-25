<?php

namespace App\Filament\RichEditor\Plugins;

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
                ->jsHandler(<<<'JS'
                    (() => {
                        const editor = $getEditor()
                        if (!editor) {
                            return
                        }

                        const existing = document.querySelector('.fi-shop-font-size-popover')
                        if (existing) {
                            existing.remove()
                        }

                        const currentRaw = editor.getAttributes('shopFontSize')?.size
                        const current = Math.max(
                            10,
                            Math.min(96, parseInt(currentRaw ?? '16', 10) || 16),
                        )

                        const panel = document.createElement('div')
                        panel.className = 'fi-shop-font-size-popover'
                        panel.innerHTML =
                            '<label>اندازه متن (px)</label>' +
                            '<input type="number" min="10" max="96" step="1" value="' +
                            current +
                            '" />' +
                            '<div class="fi-shop-font-size-popover-actions">' +
                            '<button type="button" data-cancel>بستن</button>' +
                            '<button type="button" class="is-primary" data-done>تایید</button>' +
                            '</div>'

                        document.body.appendChild(panel)

                        const input = panel.querySelector('input')
                        const cancelButton = panel.querySelector('[data-cancel]')
                        const doneButton = panel.querySelector('[data-done]')

                        const clamp = (value) =>
                            Math.max(10, Math.min(96, parseInt(value, 10) || current))

                        const apply = () => {
                            const size = String(clamp(input.value))
                            editor.chain().focus().setShopFontSize(size).run()
                        }

                        const position = () => {
                            const tool =
                                $el?.closest?.('[data-rich-editor-tool]') ??
                                document.activeElement
                            const rect = tool?.getBoundingClientRect?.()
                            if (!rect) {
                                panel.style.top = '20%'
                                panel.style.left = '50%'
                                panel.style.transform = 'translateX(-50%)'
                                return
                            }

                            panel.style.top = `${rect.bottom + 8}px`
                            panel.style.left = `${Math.max(8, rect.left)}px`
                            panel.style.transform = 'none'
                        }

                        const remove = () => {
                            document.removeEventListener('mousedown', onOutside, true)
                            panel.remove()
                        }

                        const onOutside = (event) => {
                            if (!panel.contains(event.target)) {
                                remove()
                            }
                        }

                        input.addEventListener('input', apply)
                        cancelButton?.addEventListener('click', remove)
                        doneButton?.addEventListener('click', () => {
                            apply()
                            remove()
                        })

                        position()
                        input.focus()
                        input.select()
                        window.setTimeout(() => {
                            document.addEventListener('mousedown', onOutside, true)
                        }, 0)
                    })()
                JS),
        ];
    }

    /**
     * @return array<Action>
     */
    public function getEditorActions(): array
    {
        return [];
    }
}
