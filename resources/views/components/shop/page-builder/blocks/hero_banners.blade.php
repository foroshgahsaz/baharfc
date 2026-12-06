@php
    $banners = collect($block['banners'] ?? []);
    $spacing = $block['spacing'] ?? [];
    // هیرو هم‌عرض منو و کانتینر سایت (نه تمام‌عرض صفحه)
    $spacing['width'] = 'container';
@endphp

<x-shop.page-builder.section :spacing="$spacing">
    <x-shop.home-hero :banners="$banners" />
</x-shop.page-builder.section>