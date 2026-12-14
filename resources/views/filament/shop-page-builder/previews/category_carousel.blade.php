@php
    use App\Support\Shop\ShopPageBlockCatalog;

    $meta = ShopPageBlockCatalog::meta('category_carousel');
    $summary = ShopPageBlockCatalog::summary('category_carousel', ['mode' => $mode ?? null]);
@endphp
@include('filament.shop-page-builder.previews.partials.wireframe', [
    'variant' => 'categories',
    'accent' => $meta['accent'],
    'caption' => $summary !== '' ? $summary : 'کاروسل دسته',
])