<?php

namespace App\Filament\Resources\ShopPages\Pages;

use App\Filament\Resources\ShopPages\ShopPageResource;
use App\Support\BlogHtmlSanitizer;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditShopPage extends EditRecord
{
    protected static string $resource = ShopPageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! is_array($data['blocks'] ?? null)) {
            return $data;
        }

        $sanitizer = app(BlogHtmlSanitizer::class);

        $data['blocks'] = collect($data['blocks'])
            ->map(function ($block) use ($sanitizer) {
                if (! is_array($block) || ($block['type'] ?? '') !== 'rich_text') {
                    return $block;
                }

                $blockData = is_array($block['data'] ?? null) ? $block['data'] : [];
                if (isset($blockData['body'])) {
                    $blockData['body'] = $sanitizer->clean((string) $blockData['body']);
                }
                $block['data'] = $blockData;

                return $block;
            })
            ->values()
            ->all();

        return $data;
    }
}