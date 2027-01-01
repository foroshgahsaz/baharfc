@props([
    'title',
    'subtitle' => null,
    'posts',
    'columns' => 3,
    'moreLabel' => 'مشاهده همه',
    'moreUrl',
])

@php
    $columns = max(2, min(4, (int) $columns));
@endphp

<section class="home-blog-posts" aria-label="{{ $title }}">
    <header class="home-blog-posts__head">
        <div class="home-blog-posts__title">
            <span class="home-blog-posts__icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 19.5A2.5 2.5 0 0 0 6.5 17H20" />
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
                    <path d="M8 7h8M8 11h8M8 15h5" />
                </svg>
            </span>
            <div>
                <h2>{{ $title }}</h2>
                @if (filled($subtitle))
                    <p>{{ $subtitle }}</p>
                @endif
            </div>
        </div>
        <a href="{{ $moreUrl }}" class="home-blog-posts__more">
            <span>{{ $moreLabel }}</span>
            <span class="home-blog-posts__more-icon" aria-hidden="true">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
            </span>
        </a>
    </header>

    <div class="fs-blog-grid home-blog-posts__grid" style="--home-blog-cols: {{ $columns }}">
        @foreach ($posts as $post)
            <x-shop.blog-post-card :post="$post" />
        @endforeach
    </div>
</section>