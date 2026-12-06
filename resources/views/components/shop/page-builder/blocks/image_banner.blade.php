@if (filled($block['image_url'] ?? null))
    <x-shop.page-builder.section :spacing="$block['spacing'] ?? []">
        <figure class="shop-pb-image-banner">
            @if (filled($block['link_url'] ?? null))
                <a href="{{ $block['link_url'] }}">
                    <img src="{{ $block['image_url'] }}" alt="{{ $block['alt'] ?? '' }}" loading="lazy" decoding="async">
                </a>
            @else
                <img src="{{ $block['image_url'] }}" alt="{{ $block['alt'] ?? '' }}" loading="lazy" decoding="async">
            @endif
        </figure>
    </x-shop.page-builder.section>
@endif