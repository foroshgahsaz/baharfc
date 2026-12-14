@php
    use App\Support\Shop\ShopPageBlockCatalog;

    $meta = ShopPageBlockCatalog::meta('category_header');
@endphp
@include('filament.shop-page-builder.previews.partials.wireframe', [
    'variant' => 'breadcrumb',
    'accent' => $meta['accent'],
    'caption' => 'سرصفحه دسته',
])