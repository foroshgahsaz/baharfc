<x-shop.page-builder.section :spacing="$block['spacing'] ?? []">
    <x-shop.home-category-strip :home-categories="collect($block['homeCategories'] ?? [])" />
</x-shop.page-builder.section>