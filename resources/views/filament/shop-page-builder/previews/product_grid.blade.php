@php
    use App\Support\Shop\ShopPageBlockCatalog;

    $meta = ShopPageBlockCatalog::meta('product_grid');
    $summary = ShopPageBlockCatalog::summary('product_grid', [
        'title' => $title ?? null,
        'source' => $source ?? null,
    ]);
@endphp
@include('filament.shop-page-builder.previews.partials.wireframe', [
    'variant' => 'grid',
    'accent' => $meta['accent'],
    'caption' => $summary !== '' ? $summary : 'شبکه محصول',
])