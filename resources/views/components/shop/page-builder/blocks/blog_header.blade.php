<x-shop.page-builder.section :spacing="$block['spacing'] ?? []">
    <header class="fs-blog-page-head wrap shop-pb-blog-head">
        <h1>{{ $block['heading'] ?? 'بلاگ' }}</h1>
        @if (filled($block['subheading'] ?? null))
            <p>{{ $block['subheading'] }}</p>
        @endif
    </header>
</x-shop.page-builder.section>