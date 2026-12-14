@php
    use App\Support\Shop\ShopPageBlockCatalog;

    $meta = ShopPageBlockCatalog::meta('blog_listing');
@endphp
@include('filament.shop-page-builder.previews.partials.wireframe', [
    'variant' => 'blog',
    'accent' => $meta['accent'],
    'caption' => 'مطالب بلاگ + سایدبار',
])