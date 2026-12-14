@php
    /** @var \App\Services\Traffic\TrafficSessionAnalyticsService|null $sessionAnalytics */
    $sessionAnalytics = $data['sessionAnalytics'] ?? null;
@endphp

<div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
        <p class="text-xs text-gray-500">بازدیدکننده یکتا (نشست)</p>
        <p class="mt-1 text-2xl font-bold">{{ number_format($data['uniqueSessions']) }}</p>
    </div>
    <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
        <p class="text-xs text-gray-500">میانگین صفحه هر نشست</p>
        <p class="mt-1 text-2xl font-bold">{{ number_format($data['avgPagesPerSession'], 1) }}</p>
    </div>
    <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
        <p class="text-xs text-gray-500">میانگین زمان نشست</p>
        <p class="mt-1 text-2xl font-bold">
            {{ $sessionAnalytics?->formatDuration($data['avgSessionDurationSeconds']) ?? '—' }}
        </p>
    </div>
    <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
        <p class="text-xs text-gray-500">نرخ پرش (یک صفحه)</p>
        <p class="mt-1 text-2xl font-bold">{{ number_format($data['bounceRatePercent'], 1) }}٪</p>
    </div>
</div>

<div class="mb-8 grid gap-6 lg:grid-cols-3">
    <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">منبع ورود</h3>
        <table class="mt-3 w-full text-sm">
            <tbody>
                @forelse ($data['sessionsBySource'] as $row)
                    <tr class="border-t border-gray-100 dark:border-gray-800">
                        <td class="py-2">{{ $row->source->label() }}</td>
                        <td class="py-2 text-left font-mono text-xs">{{ number_format($row->session_count) }}</td>
                    </tr>
                @empty
                    <tr><td class="py-4 text-center text-gray-400" colspan="2">داده‌ای نیست.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">ارجاع‌دهنده‌ها</h3>
        <table class="mt-3 w-full text-sm">
            <tbody>
                @forelse ($data['topReferrers'] as $row)
                    <tr class="border-t border-gray-100 dark:border-gray-800">
                        <td class="py-2 break-all pe-2" dir="ltr">{{ $row->referrer_host }}</td>
                        <td class="py-2 text-left font-mono text-xs whitespace-nowrap">{{ number_format($row->session_count) }}</td>
                    </tr>
                @empty
                    <tr><td class="py-4 text-center text-gray-400" colspan="2">ارجاع خارجی ثبت نشده.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">دستگاه</h3>
        <table class="mt-3 w-full text-sm">
            <tbody>
                @forelse ($data['sessionsByDevice'] as $row)
                    <tr class="border-t border-gray-100 dark:border-gray-800">
                        <td class="py-2">{{ $sessionAnalytics?->deviceLabel($row->device_type) ?? $row->device_type }}</td>
                        <td class="py-2 text-left font-mono text-xs">{{ number_format($row->session_count) }}</td>
                    </tr>
                @empty
                    <tr><td class="py-4 text-center text-gray-400" colspan="2">—</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@include('filament.pages.partials.traffic-top-table', [
    'title' => 'صفحات ورود (Landing)',
    'rows' => $data['topLandingPaths']->map(fn ($r) => (object) ['label' => $r->landing_path, 'total_views' => $r->session_count]),
])

<div class="mt-8 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
    <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">آخرین سفرهای کاربر (نشست‌ها)</h3>
    <p class="mt-1 text-xs text-gray-500">مسیر صفحات، منبع ورود و زمان تقریبی روی هر صفحه.</p>

    <div class="mt-4 space-y-4">
        @forelse ($data['recentSessions'] as $session)
            <details class="rounded-lg border border-gray-100 dark:border-gray-800">
                <summary class="cursor-pointer list-none px-4 py-3 text-sm">
                    <span class="font-medium">{{ $session->started_at?->timezone(config('app.timezone'))->format('Y/m/d H:i') }}</span>
                    <span class="mx-2 text-gray-400">·</span>
                    <span>{{ $session->source->label() }}</span>
                    @if ($session->referrer_host)
                        <span class="text-gray-500" dir="ltr">({{ $session->referrer_host }})</span>
                    @endif
                    <span class="mx-2 text-gray-400">·</span>
                    <span>{{ $session->hits_count }} صفحه</span>
                    <span class="mx-2 text-gray-400">·</span>
                    <span>{{ $sessionAnalytics?->formatDuration((int) $session->total_duration_seconds) }}</span>
                    @if ($session->user)
                        <span class="mx-2 text-gray-400">·</span>
                        <span class="text-brand-600">{{ $session->user->name }}</span>
                    @endif
                </summary>
                <ol class="border-t border-gray-100 px-4 py-3 text-sm dark:border-gray-800">
                    @foreach ($session->hits as $hit)
                        <li class="flex flex-wrap items-baseline gap-2 border-b border-dashed border-gray-50 py-2 last:border-0 dark:border-gray-900">
                            <span class="font-mono text-xs text-gray-500">{{ $hit->viewed_at?->format('H:i:s') }}</span>
                            <span dir="ltr" class="break-all">{{ $hit->path }}</span>
                            @if ($hit->entity_type && $hit->entity_key)
                                <span class="rounded bg-gray-100 px-2 py-0.5 text-xs dark:bg-gray-800">
                                    {{ $sessionAnalytics?->hitLabel($hit->entity_type, $hit->entity_key) }}
                                </span>
                            @endif
                            @if ($hit->duration_seconds)
                                <span class="text-xs text-gray-500">≈ {{ $sessionAnalytics?->formatDuration((int) $hit->duration_seconds) }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
                @if ($session->utm_source)
                    <p class="border-t border-gray-100 px-4 py-2 text-xs text-gray-500 dark:border-gray-800">
                        UTM: {{ $session->utm_source }} / {{ $session->utm_medium }} / {{ $session->utm_campaign }}
                    </p>
                @endif
            </details>
        @empty
            <p class="py-6 text-center text-sm text-gray-400">در این بازه نشستی ثبت نشده است. پس از migrate و بازدید واقعی از فروشگاه، داده‌ها اینجا ظاهر می‌شوند.</p>
        @endforelse
    </div>
</div>