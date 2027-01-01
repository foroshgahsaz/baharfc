<?php

namespace App\Services\Shop;

use App\Enums\HomeCarouselStyle;
use App\Enums\ProductType;
use App\Enums\ShopPageProductSource;
use App\Models\Banner;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Product;
use App\Support\BlogHtmlSanitizer;
use App\Support\Shop\ShopPageBlockNormalizer;
use App\Support\ShopPageBlockSpacing;
use App\Support\ShopPageWidgetSection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ResolveShopPageBlocks
{
    public function __construct(
        protected BlogHtmlSanitizer $htmlSanitizer,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @param  array<string, mixed>  $context
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public function hydrate(array $blocks, array $context = []): array
    {
        $blocks = ShopPageBlockNormalizer::normalize($blocks);
        $resolved = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = (string) ($block['type'] ?? '');
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            $payload = match ($type) {
                'hero_banners' => $this->heroBanners($data),
                'category_carousel' => $this->categoryCarousel($data),
                'special_deals' => $this->specialDeals($data),
                'product_carousel' => $this->productCarousel($data),
                'product_grid' => $this->productGrid($data),
                'rich_text' => $this->richText($data),
                'newsletter' => $this->newsletter($data),
                'image_banner' => $this->imageBanner($data),
                'blog_posts' => $this->blogPosts($data),
                'catalog_listing' => $this->catalogListing($data, $context),
                'products_catalog_listing' => $this->productsCatalogListing($data, $context),
                'category_header' => $this->categoryHeader($data, $context),
                'blog_header' => $this->blogHeader($data, $context),
                'blog_listing' => $this->blogListing($data, $context),
                'contact_form' => $this->contactForm($data, $context),
                default => null,
            };

            if ($payload === null) {
                continue;
            }

            $resolved[] = [
                'type' => $type,
                'data' => array_merge(
                    ['spacing' => ShopPageBlockSpacing::extract($data)],
                    $payload,
                ),
            ];
        }

        return $resolved;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function heroBanners(array $data): array
    {
        $source = (string) ($data['source'] ?? 'admin_banners');

        if ($source === 'manual') {
            $banners = collect($data['slides'] ?? [])
                ->filter(fn ($row) => is_array($row))
                ->map(function (array $row): Banner {
                    return new Banner([
                        'title' => $row['title'] ?? '',
                        'image_path' => $row['image_path'] ?? null,
                        'image_url' => $row['image_url'] ?? null,
                        'mobile_image_path' => $row['mobile_image_path'] ?? null,
                        'mobile_image_url' => $row['mobile_image_url'] ?? null,
                        'link_url' => $row['link_url'] ?? null,
                        'is_active' => true,
                    ]);
                })
                ->filter(fn (Banner $banner) => filled($banner->slideImageUrl()))
                ->values();

            return ['banners' => $banners];
        }

        $limit = max(1, min(12, (int) ($data['limit'] ?? 8)));

        $banners = Banner::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->limit($limit)
            ->get();

        return ['banners' => $banners];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    protected function categoryCarousel(array $data): ?array
    {
        if (! Schema::hasColumn('categories', 'show_on_home')) {
            return ['homeCategories' => collect()];
        }

        $mode = (string) ($data['mode'] ?? 'show_on_home');
        $limit = max(1, min(32, (int) ($data['limit'] ?? 24)));

        $query = Category::query()
            ->where('is_active', true)
            ->when(
                Schema::hasTable('products'),
                fn ($q) => $q->withCount(['products' => fn ($products) => $products->where('is_active', true)]),
            )
            ->orderBy('sort_order');

        if ($mode === 'selected') {
            $ids = collect($data['category_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->values()
                ->all();

            if ($ids === []) {
                return ['homeCategories' => collect()];
            }

            $query->whereIn('id', $ids);
        } else {
            $query->where('show_on_home', true);
        }

        return [
            'homeCategories' => $query->limit($limit)->get(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function specialDeals(array $data): array
    {
        $limit = max(1, min(24, (int) ($data['limit'] ?? 12)));

        $products = Product::query()
            ->where('is_active', true)
            ->where('type', ProductType::Simple)
            ->whereNotNull('compare_at_price')
            ->whereColumn('compare_at_price', '>', 'price')
            ->orderByRaw('((compare_at_price - price) / compare_at_price) DESC')
            ->orderBy('sort_order')
            ->limit($limit)
            ->get();

        return [
            'title' => (string) ($data['title'] ?? ''),
            'products' => $products,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function productCarousel(array $data): array
    {
        $style = HomeCarouselStyle::tryFrom((string) ($data['style'] ?? '')) ?? HomeCarouselStyle::Style1;
        $categorySlug = null;
        $categoryId = (int) ($data['category_id'] ?? 0);
        if ($categoryId > 0) {
            $categorySlug = Category::query()->whereKey($categoryId)->value('slug');
        }

        return [
            'style' => $style,
            'section' => new ShopPageWidgetSection(
                title: (string) ($data['title'] ?? ''),
                subtitle: filled($data['subtitle'] ?? null) ? (string) $data['subtitle'] : null,
                moreLabel: (string) ($data['more_label'] ?? 'محصولات بیشتر'),
                moreUrl: filled($data['more_url'] ?? null) ? (string) $data['more_url'] : null,
                categorySlug: is_string($categorySlug) ? $categorySlug : null,
            ),
            'products' => $this->resolveProducts($data),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function productGrid(array $data): array
    {
        $columns = max(2, min(4, (int) ($data['columns'] ?? 4)));

        return [
            'title' => (string) ($data['title'] ?? ''),
            'subtitle' => (string) ($data['subtitle'] ?? ''),
            'columns' => $columns,
            'products' => $this->resolveProducts($data),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, Product>
     */
    protected function resolveProducts(array $data): Collection
    {
        $source = ShopPageProductSource::tryFrom((string) ($data['source'] ?? '')) ?? ShopPageProductSource::Category;
        $limit = max(1, min(24, (int) ($data['limit'] ?? 8)));

        if ($source === ShopPageProductSource::Manual) {
            $ids = collect($data['product_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->values();

            if ($ids->isEmpty()) {
                return collect();
            }

            $products = Product::query()
                ->where('is_active', true)
                ->whereIn('id', $ids)
                ->get()
                ->keyBy('id');

            return $ids
                ->map(fn (int $id) => $products->get($id))
                ->filter()
                ->values();
        }

        if ($source === ShopPageProductSource::Featured) {
            return Product::query()
                ->where('is_active', true)
                ->where('is_featured', true)
                ->orderBy('sort_order')
                ->limit($limit)
                ->get();
        }

        if ($source === ShopPageProductSource::Latest) {
            return Product::query()
                ->where('is_active', true)
                ->latest()
                ->limit($limit)
                ->get();
        }

        if ($source === ShopPageProductSource::SpecialDeals) {
            return Product::query()
                ->where('is_active', true)
                ->where('type', ProductType::Simple)
                ->whereNotNull('compare_at_price')
                ->whereColumn('compare_at_price', '>', 'price')
                ->orderByRaw('((compare_at_price - price) / compare_at_price) DESC')
                ->orderBy('sort_order')
                ->limit($limit)
                ->get();
        }

        $categoryId = (int) ($data['category_id'] ?? 0);
        if ($categoryId <= 0) {
            return collect();
        }

        return Product::query()
            ->where('is_active', true)
            ->where('category_id', $categoryId)
            ->orderBy('sort_order')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function blogPosts(array $data): array
    {
        $limit = max(1, min(12, (int) ($data['limit'] ?? 6)));

        $posts = BlogPost::query()
            ->publishedOnSite()
            ->with(['category', 'author'])
            ->latest('published_at')
            ->limit($limit)
            ->get();

        return [
            'title' => (string) ($data['title'] ?? 'آخرین مقالات'),
            'subtitle' => (string) ($data['subtitle'] ?? ''),
            'columns' => max(2, min(4, (int) ($data['columns'] ?? 3))),
            'more_label' => (string) ($data['more_label'] ?? 'مشاهده همه'),
            'more_url' => filled($data['more_url'] ?? null)
                ? (string) $data['more_url']
                : route('blog.index'),
            'posts' => $posts,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function richText(array $data): array
    {
        $body = $this->htmlSanitizer->clean((string) ($data['body'] ?? ''));

        return [
            'heading' => (string) ($data['heading'] ?? ''),
            'body' => $body,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function newsletter(array $data): array
    {
        return [
            'heading' => (string) ($data['heading'] ?? 'عضویت در خبرنامه'),
            'subheading' => (string) ($data['subheading'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    protected function imageBanner(array $data): ?array
    {
        $imagePath = $data['image_path'] ?? null;
        $imageUrl = $data['image_url'] ?? null;

        if (! filled($imagePath) && ! filled($imageUrl)) {
            return null;
        }

        $url = filled($imagePath)
            ? \Illuminate\Support\Facades\Storage::disk('public')->url((string) $imagePath)
            : (string) $imageUrl;

        return [
            'image_url' => $url,
            'link_url' => filled($data['link_url'] ?? null) ? (string) $data['link_url'] : null,
            'alt' => (string) ($data['alt'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>|null
     */
    protected function catalogListing(array $data, array $context): ?array
    {
        if (! isset($context['catalog']) || ! is_array($context['catalog'])) {
            return null;
        }

        return [
            'catalog' => $context['catalog'],
            'show_seo_description' => (bool) ($data['show_seo_description'] ?? true),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>|null
     */
    protected function categoryHeader(array $data, array $context): ?array
    {
        if (! isset($context['catalog']) || ! is_array($context['catalog'])) {
            return null;
        }

        /** @var array<string, mixed> $catalog */
        $catalog = $context['catalog'];

        return [
            'catalog' => $catalog,
            'show_count' => (bool) ($data['show_count'] ?? true),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>|null
     */
    protected function productsCatalogListing(array $data, array $context): ?array
    {
        if (! isset($context['catalog']) || ! is_array($context['catalog'])) {
            return null;
        }

        return [
            'catalog' => $context['catalog'],
            'show_seo_description' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>|null
     */
    protected function blogHeader(array $data, array $context): ?array
    {
        if (! isset($context['blog']) || ! is_array($context['blog'])) {
            return null;
        }

        return [
            'blog' => $context['blog'],
            'heading' => (string) ($data['heading'] ?? 'بلاگ'),
            'subheading' => (string) ($data['subheading'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>|null
     */
    protected function blogListing(array $data, array $context): ?array
    {
        if (! isset($context['blog']) || ! is_array($context['blog'])) {
            return null;
        }

        return [
            'blog' => $context['blog'],
            'show_featured' => (bool) ($data['show_featured'] ?? true),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>|null
     */
    protected function contactForm(array $data, array $context): ?array
    {
        if (! isset($context['contact']) || ! is_array($context['contact'])) {
            return null;
        }

        return [
            'contact' => $context['contact'],
            'heading' => (string) ($data['heading'] ?? ''),
        ];
    }
}