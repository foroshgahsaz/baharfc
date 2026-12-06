<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Support\Shop\CategoryShopPageSync;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view_category_page')
                ->label('مشاهده در سایت')
                ->url(fn () => route('categories.show', $this->record->slug))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return array_merge($data, CategoryShopPageSync::formDefaults($this->record));
    }

    protected function afterSave(): void
    {
        CategoryShopPageSync::sync($this->record, $this->form->getState());
    }
}