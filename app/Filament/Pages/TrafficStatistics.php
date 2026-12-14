<?php

namespace App\Filament\Pages;

use App\Actions\Reports\ExportTrafficStatsCsv;
use App\Enums\TrafficEntityType;
use App\Filament\Concerns\ChecksAdminPageAccess;
use App\Services\Traffic\TrafficSessionAnalyticsService;
use App\Services\Traffic\TrafficStatsService;
use App\Support\SchemaGuard;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Log;
use Throwable;
use UnitEnum;

class TrafficStatistics extends Page
{
    use ChecksAdminPageAccess;

    protected static function adminPagePermission(): string
    {
        return 'analytics.view';
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'آمار بازدید';

    protected static ?string $title = 'آمار بازدید داخلی';

    protected static string|UnitEnum|null $navigationGroup = 'گزارش‌ها';

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        if (! SchemaGuard::hasTable('traffic_daily_stats')) {
            return false;
        }

        return auth()->user()?->canAdmin('analytics.view') ?? false;
    }

    protected static ?string $slug = 'traffic-statistics';

    protected string $view = 'filament.pages.traffic-statistics';

    public ?string $fromDate = null;

    public ?string $toDate = null;

    public function mount(TrafficStatsService $stats): void
    {
        $this->fromDate = now()->subDays(6)->toDateString();
        $this->toDate = now()->toDateString();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('خروجی CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(function (ExportTrafficStatsCsv $exporter): mixed {
                    [$from, $to] = $this->parsedRange();

                    return $exporter->download($from, $to);
                }),
        ];
    }

    public function applyRange(): void
    {
        try {
            $this->parsedRange();
            Notification::make()->title('بازه به‌روز شد')->success()->send();
        } catch (\InvalidArgumentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function parsedRange(): array
    {
        $from = Carbon::parse($this->fromDate ?? now()->subDays(6))->startOfDay();
        $to = Carbon::parse($this->toDate ?? now())->endOfDay();

        if ($from->gt($to)) {
            throw new \InvalidArgumentException('تاریخ شروع نمی‌تواند بعد از پایان باشد.');
        }

        return [$from, $to];
    }

    public function getViewData(): array
    {
        try {
            [$from, $to] = $this->parsedRange();
        } catch (\InvalidArgumentException) {
            $from = now()->subDays(6)->startOfDay();
            $to = now()->endOfDay();
        }

        $service = app(TrafficStatsService::class);

        $base = [
            'fromLabel' => $from->format('Y/m/d'),
            'toLabel' => $to->format('Y/m/d'),
            'sessionsEnabled' => false,
            'sessionAnalyticsError' => null,
            'totalViews' => $service->totalViewsBetween($from, $to),
            'productViews' => $service->totalViewsBetween($from, $to, TrafficEntityType::Product),
            'blogViews' => $service->totalViewsBetween($from, $to, TrafficEntityType::BlogPost),
            'pageViews' => $service->totalViewsBetween($from, $to, TrafficEntityType::Page)
                + $service->totalViewsBetween($from, $to, TrafficEntityType::Category),
            'topProducts' => $service->topByType(TrafficEntityType::Product, $from, $to),
            'topBlogPosts' => $service->topByType(TrafficEntityType::BlogPost, $from, $to),
            'topPages' => $service->topByType(TrafficEntityType::Page, $from, $to),
            'topCategories' => $service->topByType(TrafficEntityType::Category, $from, $to),
            'uniqueSessions' => 0,
            'avgPagesPerSession' => 0,
            'avgSessionDurationSeconds' => 0,
            'bounceRatePercent' => 0.0,
            'sessionsBySource' => collect(),
            'topReferrers' => collect(),
            'topLandingPaths' => collect(),
            'sessionsByDevice' => collect(),
            'recentSessions' => collect(),
            'sessionAnalytics' => null,
        ];

        if (! SchemaGuard::hasTrafficSessionTables()) {
            $base['sessionAnalyticsError'] = 'برای آمار نشست‌ها migration جداول traffic_sessions و traffic_session_hits اجرا نشده است.';

            return $base;
        }

        try {
            /** @var TrafficSessionAnalyticsService $sessionAnalytics */
            $sessionAnalytics = app(TrafficSessionAnalyticsService::class);

            return array_merge($base, [
                'sessionsEnabled' => true,
                'uniqueSessions' => $sessionAnalytics->uniqueSessionsBetween($from, $to),
                'avgPagesPerSession' => $sessionAnalytics->avgPagesPerSession($from, $to),
                'avgSessionDurationSeconds' => $sessionAnalytics->avgSessionDurationSeconds($from, $to),
                'bounceRatePercent' => $sessionAnalytics->bounceRatePercent($from, $to),
                'sessionsBySource' => $sessionAnalytics->sessionsBySource($from, $to),
                'topReferrers' => $sessionAnalytics->topReferrerHosts($from, $to),
                'topLandingPaths' => $sessionAnalytics->topLandingPaths($from, $to),
                'sessionsByDevice' => $sessionAnalytics->sessionsByDevice($from, $to),
                'recentSessions' => $sessionAnalytics->recentSessions($from, $to),
                'sessionAnalytics' => $sessionAnalytics,
            ]);
        } catch (Throwable $exception) {
            Log::error('traffic_statistics.session_analytics_failed', [
                'message' => $exception->getMessage(),
            ]);

            $base['sessionAnalyticsError'] = 'بارگذاری آمار نشست با خطا مواجه شد. لاگ سرور را بررسی کنید یا migrate را دوباره اجرا کنید.';

            return $base;
        }
    }
}
