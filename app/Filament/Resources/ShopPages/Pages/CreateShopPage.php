<?php

namespace App\Filament\Resources\ShopPages\Pages;

use App\Enums\ShopPageStatus;
use App\Enums\ShopPageType;
use App\Filament\Resources\ShopPages\Schemas\ShopPageBlocks;
use App\Filament\Resources\ShopPages\ShopPageResource;
use Filament\Resources\Pages\CreateRecord;

class CreateShopPage extends CreateRecord
{
    protected static string $resource = ShopPageResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['status'] ??= ShopPageStatus::Draft->value;

        if (($data['type'] ?? null) === ShopPageType::Home->value && empty($data['blocks'])) {
            $data['blocks'] = ShopPageBlocks::starterHomeBlocks();
        }

        if (($data['type'] ?? null) === ShopPageType::Category->value && empty($data['blocks'])) {
            $data['blocks'] = ShopPageBlocks::starterCategoryBlocks();
        }

        if (($data['type'] ?? null) === ShopPageType::BlogIndex->value && empty($data['blocks'])) {
            $data['blocks'] = ShopPageBlocks::starterBlogIndexBlocks();
        }

        if (($data['type'] ?? null) === ShopPageType::ProductsIndex->value && empty($data['blocks'])) {
            $data['blocks'] = ShopPageBlocks::starterProductsIndexBlocks();
        }

        if (($data['type'] ?? null) === ShopPageType::Contact->value && empty($data['blocks'])) {
            $data['blocks'] = ShopPageBlocks::starterContactBlocks();
        }

        return $data;
    }
}