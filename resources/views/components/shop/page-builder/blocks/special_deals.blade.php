<x-shop.page-builder.section :spacing="$block['spacing'] ?? []">
    <x-shop.home-special-deals :special-deal-products="collect($block['products'] ?? [])" />
</x-shop.page-builder.section>