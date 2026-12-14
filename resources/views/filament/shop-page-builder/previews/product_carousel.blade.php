@php
    use App\Support\Shop\ShopPageBlockCatalog;

    $meta = ShopPageBlockCatalog::meta('product_carousel');
    $summary = ShopPageBlockCatalog::summary('product_carousel', [
        'title' => $title ?? null,
        'source' => $source ?? null,
    ]);
@endphp
@include('filament.shop-page-builder.previews.partials.wireframe', [
    'variant' => 'carousel',
    'accent' => $meta['accent'],
    'caption' => $summary !== '' ? $summary : 'کاروسل محصول',
])