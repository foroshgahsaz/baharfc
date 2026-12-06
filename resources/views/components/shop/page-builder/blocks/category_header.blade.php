@php
    use App\Support\JalaliDate;

    $catalog = is_array($block['catalog'] ?? null) ? $block['catalog'] : [];
    $category = $catalog['category'] ?? null;
    $products = $catalog['products'] ?? null;
@endphp

<x-shop.page-builder.section :spacing="$block['spacing'] ?? []">
    <div class="fs-catalog-page wrap shop-pb-category-head">
        <nav class="fs-catalog-breadcrumb" aria-label="مسیر">
            <a href="{{ route('home') }}">خانه</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('products.index') }}">فروشگاه</a>
            @if ($category)
                @if ($category->parent)
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('categories.show', $category->parent->slug) }}">{{ $category->parent->name }}</a>
                @endif
                <span aria-hidden="true">/</span>
                <span>{{ $category->name }}</span>
            @endif
        </nav>

        <header class="fs-catalog-head">
            <h1>{{ $category?->name ?? 'همه محصولات' }}</h1>
            @if (($block['show_count'] ?? true) && $products)
                <p class="fs-catalog-count">{{ JalaliDate::toPersianDigits((string) $products->total()) }} محصول</p>
            @endif
        </header>
    </div>
</x-shop.page-builder.section>