@php
    $banners = collect($block['banners'] ?? []);
@endphp

<x-shop.page-builder.section :spacing="$block['spacing'] ?? []">
    <x-shop.home-hero :banners="$banners" />
</x-shop.page-builder.section>