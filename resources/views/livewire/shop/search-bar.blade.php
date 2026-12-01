<form wire:submit="search" class="search @if ($open) search--results-open @endif" wire:click.outside="closeResults">
    <input
        type="search"
        wire:model.live.debounce.250ms="q"
        placeholder="{{ $placeholder }}"
        aria-label="جستجوی محصولات"
        autocomplete="off"
    >
    <button type="submit" aria-label="جستجو">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
    </button>

    @if ($open)
        <div class="search-results" role="listbox">
            @forelse ($results as $item)
                <a href="{{ route('products.show', $item['slug']) }}" wire:navigate role="option" class="search-results-link">
                    <span class="search-results-thumb" aria-hidden="true">
                        @if (! empty($item['image_url']))
                            <img src="{{ $item['image_url'] }}" alt="" width="48" height="48" loading="lazy" decoding="async">
                        @else
                            <span class="search-results-thumb-placeholder">📦</span>
                        @endif
                    </span>
                    <span class="search-results-body">
                        <span class="search-results-name">{{ $item['name'] }}</span>
                        <span class="search-results-price">{{ $item['formatted_price'] }}</span>
                    </span>
                </a>
            @empty
                <p class="search-results-empty">محصولی یافت نشد</p>
            @endforelse
        </div>
    @endif
</form>