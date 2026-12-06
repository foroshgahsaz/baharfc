@props(['spacing' => []])

@php
    use App\Support\ShopPageBlockSpacing;

    $spacing = is_array($spacing) ? $spacing : [];
    $classes = ShopPageBlockSpacing::wrapperClasses($spacing);
    $style = ShopPageBlockSpacing::wrapperStyle($spacing);
@endphp

<section {{ $attributes->merge(['class' => $classes]) }} @if ($style !== '') style="{{ $style }}" @endif>
    <div @class(['shop-pb-section__inner' => ($spacing['width'] ?? 'container') === 'container'])>
        {{ $slot }}
    </div>
</section>