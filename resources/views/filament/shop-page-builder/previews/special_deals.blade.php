@php
    use App\Support\Shop\ShopPageBlockCatalog;

    $meta = ShopPageBlockCatalog::meta('special_deals');
    $summary = ShopPageBlockCatalog::summary('special_deals', ['title' => $title ?? null]);
@endphp
@include('filament.shop-page-builder.previews.partials.wireframe', [
    'variant' => 'deals',
    'accent' => $meta['accent'],
    'caption' => $summary !== '' ? $summary : 'پیشنهاد شگفت‌انگیز',
])