@php
    use App\Support\Shop\ShopPageBlockCatalog;

    $meta = ShopPageBlockCatalog::meta('contact_form');
@endphp
@include('filament.shop-page-builder.previews.partials.wireframe', [
    'variant' => 'form',
    'accent' => $meta['accent'],
    'heading' => $heading ?? null,
    'caption' => ShopPageBlockCatalog::summary('contact_form', ['heading' => $heading ?? null]) ?: 'فرم تماس',
])