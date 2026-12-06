@php
    use App\Enums\HomeCarouselStyle;

    $style = $block['style'] ?? HomeCarouselStyle::Style1;
    $isStyle2 = $style instanceof HomeCarouselStyle
        ? $style === HomeCarouselStyle::Style2
        : (string) $style === HomeCarouselStyle::Style2->value;
    $section = $block['section'] ?? null;
    $products = collect($block['products'] ?? []);
@endphp

@if ($section && $products->isNotEmpty())
    <x-shop.page-builder.section :spacing="$block['spacing'] ?? []">
        @if ($isStyle2)
            <x-shop.home-carousel-style-2 :section="$section" :products="$products" />
        @else
            <x-shop.home-carousel-style-1 :section="$section" :products="$products" />
        @endif
    </x-shop.page-builder.section>
@endif