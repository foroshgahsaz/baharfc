<?php

namespace App\Filament\RichEditor\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\EditorCommand;
use Filament\Forms\Components\TextInput;
use Filament\Support\Enums\Width;

class ShopFontSizeAction
{
    public static function make(): Action
    {
        return Action::make('fontSize')
            ->label('اندازه متن')
            ->modalHeading('اندازه متن (پیکسل)')
            ->modalDescription('عدد را وارد کنید؛ تغییر را بلافاصله در متن انتخاب‌شده می‌بینید.')
            ->modalWidth(Width::Small)
            ->fillForm(function (array $arguments): array {
                $size = $arguments['size'] ?? null;
                if (! is_numeric($size)) {
                    $size = 16;
                }

                return [
                    'size' => (int) max(10, min(96, (int) $size)),
                ];
            })
            ->schema([
                TextInput::make('size')
                    ->label('اندازه')
                    ->numeric()
                    ->minValue(10)
                    ->maxValue(96)
                    ->suffix('px')
                    ->required()
                    ->live(debounce: 200)
                    ->afterStateUpdated(function ($state, RichEditor $component, array $arguments): void {
                        if (! is_numeric($state)) {
                            return;
                        }

                        self::apply($component, $arguments, (int) $state);
                    }),
            ])
            ->action(function (array $arguments, array $data, RichEditor $component): void {
                if (! is_numeric($data['size'] ?? null)) {
                    return;
                }

                self::apply($component, $arguments, (int) $data['size']);
            });
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    protected static function apply(RichEditor $component, array $arguments, int $size): void
    {
        $size = max(10, min(96, $size));
        $isSingleCharacterSelection = ($arguments['editorSelection']['head'] ?? null) === ($arguments['editorSelection']['anchor'] ?? null);

        $component->runCommands(
            [
                ...($isSingleCharacterSelection ? [EditorCommand::make(
                    'extendMarkRange',
                    arguments: ['shopFontSize'],
                )] : []),
                EditorCommand::make(
                    'setShopFontSize',
                    arguments: [$size],
                ),
            ],
            editorSelection: $arguments['editorSelection'],
        );
    }
}
