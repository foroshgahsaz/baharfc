@props(['hub' => null])

@php
    $hub = is_array($hub) ? $hub : [
        'popular' => [],
        'categories' => collect(),
        'site_name' => config('app.name'),
    ];
    $popular = $hub['popular'] ?? [];
    $categories = $hub['categories'] ?? collect();
    $siteName = $hub['site_name'] ?? config('app.name');
@endphp

<div id="mobileSearchPanel" class="mobile-search-panel" hidden aria-hidden="true">
    <header class="mobile-search-panel-head">
        <button type="button" class="mobile-search-panel-back" id="mobileSearchPanelClose" aria-label="بستن جستجو">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
        <div class="mobile-search-panel-field" id="mobileSearchSheet">
            <livewire:shop.search-bar
                wire:key="mobile-search-overlay"
                :placeholder="'جستجو در تمام محصولات ' . $siteName . '…'"
            />
        </div>
    </header>

    @if ($popular !== [])
        <section class="mobile-search-panel-block" aria-label="جستجوهای پرتکرار">
            <h2 class="mobile-search-panel-title">
                <span class="mobile-search-panel-title-icon" aria-hidden="true">🔔</span>
                جستجوهای پر تکرار
            </h2>
            <div class="mobile-search-panel-chips">
                @foreach ($popular as $term)
                    <a
                        href="{{ route('products.index', ['q' => $term]) }}"
                        class="mobile-search-panel-chip"
                    >{{ $term }}</a>
                @endforeach
            </div>
        </section>
    @endif

    <a href="{{ route('products.index', ['sort' => 'price_desc']) }}" class="mobile-search-panel-promo">
        <div class="mobile-search-panel-promo-text">
            <span>فروش ویژه</span>
            <strong>تخفیف‌های شگفت‌انگیز {{ $siteName }}</strong>
        </div>
        <span class="mobile-search-panel-promo-cta">مشاهده کالاها</span>
    </a>

    @if ($categories->isNotEmpty())
        <section class="mobile-search-panel-block" aria-label="دسته‌بندی‌ها">
            <h2 class="mobile-search-panel-title">
                <span class="mobile-search-panel-title-icon mobile-search-panel-title-icon--grid" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M4 4h7v7H4zm9 0h7v7h-7zM4 13h7v7H4zm9 0h7v7h-7z" fill="currentColor"/></svg>
                </span>
                دسته‌بندی‌ها
            </h2>
            <div class="mobile-search-panel-categories">
                @foreach ($categories as $category)
                    <a href="{{ route('categories.show', $category->slug) }}" class="mobile-search-panel-category">
                        <span>{{ $category->name }}</span>
                        <span class="mobile-search-panel-category-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>