<?php

namespace App\Support;

final class ShopPageBlockSpacing
{
    /**
     * @return list<\Filament\Forms\Components\Component>
     */
    public static function fields(): array
    {
        $spacingSteps = collect(range(0, 12))
            ->mapWithKeys(fn (int $step) => [(string) ($step * 8) => $step === 0 ? '۰' : (string) ($step * 8).'px'])
            ->all();

        return [
            \Filament\Forms\Components\Select::make('margin_top')
                ->label('فاصله از بالا')
                ->options($spacingSteps)
                ->default('0')
                ->native(false),
            \Filament\Forms\Components\Select::make('margin_bottom')
                ->label('فاصله از پایین')
                ->options($spacingSteps)
                ->default('0')
                ->native(false),
            \Filament\Forms\Components\Select::make('padding_top')
                ->label('پدینگ بالا')
                ->options($spacingSteps)
                ->default('0')
                ->native(false),
            \Filament\Forms\Components\Select::make('padding_bottom')
                ->label('پدینگ پایین')
                ->options($spacingSteps)
                ->default('0')
                ->native(false),
            \Filament\Forms\Components\Select::make('width')
                ->label('عرض بخش')
                ->options([
                    'container' => 'داخل کانتینر (هم‌عرض سایت)',
                    'full_bleed' => 'تمام‌عرض صفحه',
                ])
                ->default('container')
                ->native(false),
            \Filament\Forms\Components\Select::make('background')
                ->label('پس‌زمینه')
                ->options([
                    'none' => 'بدون پس‌زمینه',
                    'white' => 'سفید',
                    'muted' => 'خاکستری روشن',
                ])
                ->default('none')
                ->native(false),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function extract(array $data): array
    {
        return [
            'margin_top' => (string) ($data['margin_top'] ?? '0'),
            'margin_bottom' => (string) ($data['margin_bottom'] ?? '0'),
            'padding_top' => (string) ($data['padding_top'] ?? '0'),
            'padding_bottom' => (string) ($data['padding_bottom'] ?? '0'),
            'width' => (string) ($data['width'] ?? 'container'),
            'background' => (string) ($data['background'] ?? 'none'),
        ];
    }

    /**
     * @param  array<string, mixed>  $spacing
     */
    public static function wrapperClasses(array $spacing): string
    {
        $classes = ['shop-pb-section'];

        $width = $spacing['width'] ?? 'container';
        if ($width === 'full_bleed') {
            $classes[] = 'shop-pb-section--bleed';
        }

        $background = $spacing['background'] ?? 'none';
        if ($background === 'white') {
            $classes[] = 'shop-pb-section--bg-white';
        } elseif ($background === 'muted') {
            $classes[] = 'shop-pb-section--bg-muted';
        }

        return implode(' ', $classes);
    }

    /**
     * @param  array<string, mixed>  $spacing
     */
    public static function wrapperStyle(array $spacing): string
    {
        $parts = [];

        foreach (['margin_top', 'margin_bottom', 'padding_top', 'padding_bottom'] as $key) {
            $px = (int) ($spacing[$key] ?? 0);
            if ($px > 0) {
                $cssKey = str_replace('_', '-', $key);
                $parts[] = "{$cssKey}: {$px}px";
            }
        }

        return implode('; ', $parts);
    }
}