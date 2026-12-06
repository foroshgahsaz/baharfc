<?php

namespace App\Support\Shop;

final class ShopPageBlockNormalizer
{
    /**
     * Filament Builder may persist blocks as `{type, data}` or flat `{type, ...fields}`.
     *
     * @param  mixed  $blocks
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public static function normalize(mixed $blocks): array
    {
        if (! is_array($blocks)) {
            return [];
        }

        $normalized = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = (string) ($block['type'] ?? '');
            if ($type === '') {
                continue;
            }

            if (is_array($block['data'] ?? null)) {
                $data = $block['data'];
            } else {
                $data = $block;
                unset($data['type']);
            }

            $normalized[] = [
                'type' => $type,
                'data' => is_array($data) ? $data : [],
            ];
        }

        return $normalized;
    }

    /**
     * @param  mixed  $blocks
     */
    public static function hasRenderableBlocks(mixed $blocks): bool
    {
        return self::normalize($blocks) !== [];
    }
}