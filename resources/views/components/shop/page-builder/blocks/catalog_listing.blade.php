@php
    $catalog = is_array($block['catalog'] ?? null) ? $block['catalog'] : [];
    $showSeo = (bool) ($block['show_seo_description'] ?? true);
@endphp

<x-shop.page-builder.section :spacing="$block['spacing'] ?? []">
  @include('shop.products.partials.catalog-layout', array_merge($catalog, [
      'showSeoDescription' => $showSeo,
      'wrapPageShell' => false,
      'hideBreadcrumb' => true,
  ]))
</x-shop.page-builder.section>