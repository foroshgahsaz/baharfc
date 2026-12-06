<?php

namespace App\Filament\Resources\ShopPages;

use App\Filament\Concerns\ChecksAdminPermissions;
use App\Filament\Resources\ShopPages\Pages\CreateShopPage;
use App\Filament\Resources\ShopPages\Pages\EditShopPage;
use App\Filament\Resources\ShopPages\Pages\ListShopPages;
use App\Filament\Resources\ShopPages\Schemas\ShopPageForm;
use App\Filament\Resources\ShopPages\Tables\ShopPagesTable;
use App\Models\ShopPage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ShopPageResource extends Resource
{
    use ChecksAdminPermissions;

    protected static ?string $model = ShopPage::class;

    protected static ?string $navigationLabel = 'پیج‌بیلدر فروشگاه';

    protected static ?string $modelLabel = 'صفحه فروشگاه';

    protected static ?string $pluralModelLabel = 'پیج‌بیلدر فروشگاه';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static string|UnitEnum|null $navigationGroup = 'بازاریابی';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    protected static function adminPermissionPrefix(): string
    {
        return 'shop_pages';
    }

    protected static function requiredDatabaseTable(): ?string
    {
        return 'shop_pages';
    }

    public static function form(Schema $schema): Schema
    {
        return ShopPageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShopPagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShopPages::route('/'),
            'create' => CreateShopPage::route('/create'),
            'edit' => EditShopPage::route('/{record}/edit'),
        ];
    }
}