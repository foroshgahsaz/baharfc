<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentOrdersWidget extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'آخرین خریدها';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Order::query()->latest()->limit(10),
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('number')
                    ->label('شماره')
                    ->url(fn (Order $record): string => OrderResource::getUrl('edit', ['record' => $record])),
                TextColumn::make('user.name')
                    ->label('مشتری')
                    ->placeholder('مهمان'),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label()),
                TextColumn::make('total')
                    ->label('مبلغ')
                    ->numeric()
                    ->suffix(' تومان'),
                TextColumn::make('created_at')
                    ->label('تاریخ')
                    ->since(),
            ])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('edit', ['record' => $record]));
    }
}
