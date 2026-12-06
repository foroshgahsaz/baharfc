@php
    $spacing = $block['spacing'] ?? [];
    if (($spacing['width'] ?? 'container') === 'container') {
        $spacing['width'] = 'full_bleed';
    }
@endphp

<x-shop.page-builder.section :spacing="$spacing">
    <x-shop.home-category-strip :home-categories="collect($block['homeCategories'] ?? [])" />
</x-shop.page-builder.section>