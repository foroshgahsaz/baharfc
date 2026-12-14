@php
    use App\Support\Shop\ShopPageBlockCatalog;

    $meta = ShopPageBlockCatalog::meta('image_banner');
@endphp
@include('filament.shop-page-builder.previews.partials.wireframe', [
    'variant' => 'banner',
    'accent' => $meta['accent'],
    'caption' => ShopPageBlockCatalog::summary('image_banner', ['alt' => $alt ?? null]) ?: 'بنر تصویری',
])