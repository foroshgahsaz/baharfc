<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Pages\ProductExcelImport;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('excel_import')
                ->label('ورود اکسل')
                ->icon('heroicon-o-arrow-up-tray')
                ->url(ProductExcelImport::getUrl()),
            CreateAction::make(),
        ];
    }
}
