<?php

namespace App\Filament\RichEditor\TipTapExtensions;

use Tiptap\Core\Mark;

class ShopFontSizeExtension extends Mark
{
    public static $name = 'shopFontSize';

    /**
     * @return array<int, array<string, mixed>>
     */
    public function parseHTML(): array
    {
        return [
            [
                'tag' => 'span',
                'getAttrs' => fn ($DOMNode): bool => str_contains((string) $DOMNode->getAttribute('style'), 'font-size'),
            ],
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function addAttributes(): array
    {
        return [
            'size' => [
                'parseHTML' => function ($DOMNode): ?string {
                    $style = (string) $DOMNode->getAttribute('style');
                    if (preg_match('/font-size:\s*(\d+(?:\.\d+)?)px/i', $style, $matches)) {
                        return $matches[1];
                    }

                    return null;
                },
                'renderHTML' => function ($attributes) {
                    $size = null;
                    if (is_array($attributes)) {
                        $size = $attributes['size'] ?? null;
                    } elseif (is_object($attributes)) {
                        $size = $attributes->size ?? null;
                    }

                    $size = is_numeric($size) ? (float) $size : null;
                    if ($size === null || $size < 8 || $size > 120) {
                        return [];
                    }

                    return [
                        'style' => 'font-size: '.((int) round($size)).'px',
                    ];
                },
            ],
        ];
    }

    /**
     * @param  object  $mark
     * @param  array<string, mixed>  $HTMLAttributes
     * @return array<mixed>
     */
    public function renderHTML($mark, $HTMLAttributes = []): array
    {
        return [
            'span',
            $HTMLAttributes,
            0,
        ];
    }
}
