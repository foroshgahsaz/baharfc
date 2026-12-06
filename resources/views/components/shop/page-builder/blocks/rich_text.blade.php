<x-shop.page-builder.section :spacing="$block['spacing'] ?? []">
    <article class="shop-pb-rich fs-product-prose">
        @if (filled($block['heading'] ?? null))
            <h2 class="shop-pb-rich__title">{{ $block['heading'] }}</h2>
        @endif
        @if (filled($block['body'] ?? null))
            {!! $block['body'] !!}
        @endif
    </article>
</x-shop.page-builder.section>