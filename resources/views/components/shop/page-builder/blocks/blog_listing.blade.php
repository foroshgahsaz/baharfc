@php
    $blog = is_array($block['blog'] ?? null) ? $block['blog'] : [];
@endphp

<x-shop.page-builder.section :spacing="$block['spacing'] ?? []">
    @include('shop.blog.partials.blog-layout', array_merge($blog, [
        'wrapPageShell' => false,
        'hideHeader' => true,
        'showFeatured' => (bool) ($block['show_featured'] ?? true),
    ]))
</x-shop.page-builder.section>