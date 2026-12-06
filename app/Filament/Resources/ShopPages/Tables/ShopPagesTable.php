<?php

namespace App\Filament\Resources\ShopPages\Tables;

use App\Enums\ShopPageStatus;
use App\Enums\ShopPageType;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ShopPagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('عنوان')->searchable()->sortable(),
                TextColumn::make('type')
                    ->label('نوع')
                    ->formatStateUsing(fn ($state) => $state instanceof ShopPageType ? $state->label() : (string) $state)
                    ->badge(),
                TextColumn::make('slug')
                    ->label('نامک')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('category.name')
                    ->label('دسته')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->formatStateUsing(fn ($state) => $state instanceof ShopPageStatus ? $state->label() : (string) $state)
                    ->badge()
                    ->color(fn ($state) => ($state instanceof ShopPageStatus ? $state : ShopPageStatus::tryFrom((string) $state)) === ShopPageStatus::Published ? 'success' : 'gray'),
                IconColumn::make('is_home')->label('صفحه اصلی')->boolean(),
                TextColumn::make('updated_at')->label('به‌روزرسانی')->dateTime('Y/m/d H:i')->sortable(),
            ])
            ->defaultSort('updated_at', 'desc');
    }
}