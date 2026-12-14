@php
    use App\Support\Shop\ShopPageBlockCatalog;

    $meta = ShopPageBlockCatalog::meta('hero_banners');
    $summary = ShopPageBlockCatalog::summary('hero_banners', ['source' => $source ?? null, 'limit' => $limit ?? null]);
@endphp
@include('filament.shop-page-builder.previews.partials.wireframe', [
    'variant' => 'hero',
    'accent' => $meta['accent'],
    'caption' => $summary !== '' ? $summary : 'اسلایدر هیرو',
])