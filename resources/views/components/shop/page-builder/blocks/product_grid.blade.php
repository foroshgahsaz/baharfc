@php
    $products = collect($block['products'] ?? []);
    $columns = (int) ($block['columns'] ?? 4);
    $gridClass = match ($columns) {
        2 => 'sm:grid-cols-2',
        3 => 'sm:grid-cols-2 lg:grid-cols-3',
        default => 'sm:grid-cols-2 lg:grid-cols-4',
    };
@endphp

<x-shop.page-builder.section :spacing="$block['spacing'] ?? []">
    <section class="shop-pb-product-grid" aria-label="{{ $block['title'] ?? 'محصولات' }}">
        @if (filled($block['title'] ?? null))
            <header class="shop-pb-product-grid__head">
                <h2>{{ $block['title'] }}</h2>
                @if (filled($block['subtitle'] ?? null))
                    <p>{{ $block['subtitle'] }}</p>
                @endif
            </header>
        @endif
        <div class="grid gap-5 {{ $gridClass }}">
            @forelse ($products as $product)
                <x-shop.product-card :product="$product" />
            @empty
                <p class="col-span-full shop-pb-empty">محصولی برای نمایش نیست.</p>
            @endforelse
        </div>
    </section>
</x-shop.page-builder.section>