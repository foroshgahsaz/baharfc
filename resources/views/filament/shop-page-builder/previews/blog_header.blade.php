@php
    use App\Support\Shop\ShopPageBlockCatalog;

    $meta = ShopPageBlockCatalog::meta('blog_header');
@endphp
@include('filament.shop-page-builder.previews.partials.wireframe', [
    'variant' => 'breadcrumb',
    'accent' => $meta['accent'],
    'heading' => $heading ?? 'بلاگ',
    'caption' => ShopPageBlockCatalog::summary('blog_header', ['heading' => $heading ?? null]) ?: 'سرصفحه بلاگ',
])