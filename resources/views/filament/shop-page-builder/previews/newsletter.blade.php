@php
    use App\Support\Shop\ShopPageBlockCatalog;

    $meta = ShopPageBlockCatalog::meta('newsletter');
@endphp
@include('filament.shop-page-builder.previews.partials.wireframe', [
    'variant' => 'newsletter',
    'accent' => $meta['accent'],
    'caption' => filled($heading ?? null) ? $heading : 'خبرنامه',
])