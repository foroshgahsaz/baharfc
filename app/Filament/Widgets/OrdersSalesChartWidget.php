<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\JalaliDate;
use Filament\Widgets\ChartWidget;

class OrdersSalesChartWidget extends ChartWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'فروش ۱۴ روز اخیر (تومان)';

    protected ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $paidStatuses = [
            OrderStatus::Paid,
            OrderStatus::Processing,
            OrderStatus::Shipped,
            OrderStatus::Delivered,
        ];

        $labels = [];
        $totals = [];

        for ($i = 13; $i >= 0; $i--) {
            $day = today()->subDays($i);
            $labels[] = JalaliDate::toPersianDigits((string) $day->format('m/d'));
            $sum = Order::query()
                ->whereIn('status', $paidStatuses)
                ->whereDate('created_at', $day)
                ->sum('total');
            $totals[] = (int) $sum;
        }

        return [
            'datasets' => [
                [
                    'label' => 'فروش',
                    'data' => $totals,
                    'backgroundColor' => 'rgba(20, 184, 166, 0.65)',
                    'borderColor' => 'rgb(20, 184, 166)',
                    'borderWidth' => 1,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
