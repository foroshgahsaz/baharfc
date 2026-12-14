@php
    use App\Support\Shop\ShopPageBlockCatalog;

    $meta = ShopPageBlockCatalog::meta('products_catalog_listing');
@endphp
@include('filament.shop-page-builder.previews.partials.wireframe', [
    'variant' => 'catalog',
    'accent' => $meta['accent'],
    'caption' => 'فهرست همه محصولات',
])