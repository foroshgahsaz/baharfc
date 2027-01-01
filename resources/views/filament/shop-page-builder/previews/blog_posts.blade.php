@php
    use App\Support\Shop\ShopPageBlockCatalog;

    $meta = ShopPageBlockCatalog::meta('blog_posts');
    $summary = ShopPageBlockCatalog::summary('blog_posts', [
        'title' => $title ?? null,
        'limit' => $limit ?? null,
    ]);
@endphp
@include('filament.shop-page-builder.previews.partials.wireframe', [
    'variant' => 'grid',
    'accent' => $meta['accent'],
    'caption' => $summary !== '' ? $summary : 'آخرین مقالات',
])