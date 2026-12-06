<x-shop.page-builder.section :spacing="$block['spacing'] ?? []">
    <section class="shop-pb-newsletter" aria-label="{{ $block['heading'] ?? 'خبرنامه' }}">
        @if (filled($block['heading'] ?? null))
            <h2 class="shop-pb-newsletter__title">{{ $block['heading'] }}</h2>
        @endif
        @if (filled($block['subheading'] ?? null))
            <p class="shop-pb-newsletter__sub">{{ $block['subheading'] }}</p>
        @endif
        <livewire:shop.newsletter-subscribe />
    </section>
</x-shop.page-builder.section>