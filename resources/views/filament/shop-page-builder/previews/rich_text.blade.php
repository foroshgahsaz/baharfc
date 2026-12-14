@php
    use App\Support\Shop\ShopPageBlockCatalog;

    $meta = ShopPageBlockCatalog::meta('rich_text');
@endphp
@include('filament.shop-page-builder.previews.partials.wireframe', [
    'variant' => 'richtext',
    'accent' => $meta['accent'],
    'heading' => $heading ?? null,
    'body' => $body ?? null,
    'caption' => ShopPageBlockCatalog::summary('rich_text', ['heading' => $heading ?? null]) ?: 'متن و HTML',
])