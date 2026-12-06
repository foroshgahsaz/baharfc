@php
    $catalog = is_array($block['catalog'] ?? null) ? $block['catalog'] : [];
@endphp

<x-shop.page-builder.section :spacing="$block['spacing'] ?? []">
    @include('shop.products.partials.catalog-layout', array_merge($catalog, [
        'wrapPageShell' => false,
        'hideBreadcrumb' => true,
        'showSeoDescription' => false,
    ]))
</x-shop.page-builder.section>