@php
    $posts = collect($block['posts'] ?? []);
@endphp

@if ($posts->isNotEmpty())
    <x-shop.page-builder.section :spacing="$block['spacing'] ?? []">
        <x-shop.home-blog-posts
            :title="$block['title'] ?? 'آخرین مقالات'"
            :subtitle="$block['subtitle'] ?? null"
            :posts="$posts"
            :columns="(int) ($block['columns'] ?? 3)"
            :more-label="$block['more_label'] ?? 'مشاهده همه'"
            :more-url="$block['more_url'] ?? route('blog.index')"
        />
    </x-shop.page-builder.section>
@endif