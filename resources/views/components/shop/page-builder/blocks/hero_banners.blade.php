@php
    $banners = collect($block['banners'] ?? []);
    $spacing = $block['spacing'] ?? [];
    if (($spacing['width'] ?? 'container') === 'container') {
        $spacing['width'] = 'full_bleed';
    }
@endphp

<x-shop.page-builder.section :spacing="$spacing">
    <x-shop.home-hero :banners="$banners" />
</x-shop.page-builder.section>