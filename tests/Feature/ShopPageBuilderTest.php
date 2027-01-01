<?php

namespace Tests\Feature;

use App\Enums\ShopPageStatus;
use App\Enums\ShopPageType;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\ShopPage;
use App\Support\Shop\ShopPageBlockNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopPageBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_home_page_builder_replaces_default_home(): void
    {
        ShopPage::query()->create([
            'title' => 'خانه سفارشی',
            'type' => ShopPageType::Home,
            'status' => ShopPageStatus::Published,
            'is_home' => true,
            'blocks' => [
                [
                    'type' => 'rich_text',
                    'data' => [
                        'heading' => 'سلام پیج‌بیلدر',
                        'body' => '<p>متن تست صفحه اصلی</p>',
                    ],
                ],
            ],
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('سلام پیج‌بیلدر', false)
            ->assertSee('متن تست صفحه اصلی', false);
    }

    public function test_shop_page_storefront_url_resolves_by_type(): void
    {
        $page = ShopPage::query()->create([
            'title' => 'خانه',
            'type' => ShopPageType::Home,
            'status' => ShopPageStatus::Draft,
            'is_home' => true,
            'blocks' => [],
        ]);

        $this->assertSame(route('home'), $page->storefrontUrl());

        $static = ShopPage::query()->create([
            'title' => 'درباره',
            'slug' => 'about',
            'type' => ShopPageType::Static,
            'status' => ShopPageStatus::Draft,
            'blocks' => [],
        ]);

        $this->assertSame(route('shop.pages.show', 'about'), $static->storefrontUrl());
    }

    public function test_static_shop_page_is_available_by_slug(): void
    {
        ShopPage::query()->create([
            'title' => 'درباره ما',
            'slug' => 'about-us',
            'type' => ShopPageType::Static,
            'status' => ShopPageStatus::Published,
            'blocks' => [
                [
                    'type' => 'rich_text',
                    'data' => [
                        'heading' => 'درباره فروشگاه',
                        'body' => '<p>ما اینجاییم.</p>',
                    ],
                ],
            ],
        ]);

        $this->get(route('shop.pages.show', 'about-us'))
            ->assertOk()
            ->assertSee('درباره فروشگاه', false);
    }

    public function test_category_page_builder_overrides_category_template(): void
    {
        $category = Category::query()->create([
            'name' => 'پوشاک مردانه',
            'slug' => 'mens-wear',
            'is_active' => true,
        ]);

        ShopPage::query()->create([
            'title' => 'صفحه مردانه',
            'type' => ShopPageType::Category,
            'status' => ShopPageStatus::Published,
            'category_id' => $category->id,
            'blocks' => [
                [
                    'type' => 'rich_text',
                    'data' => [
                        'heading' => 'کالکشن مردانه',
                        'body' => '<p>ویژه این دسته</p>',
                    ],
                ],
                [
                    'type' => 'catalog_listing',
                    'data' => ['show_seo_description' => false],
                ],
            ],
        ]);

        $this->get(route('categories.show', $category->slug))
            ->assertOk()
            ->assertSee('کالکشن مردانه', false);
    }

    public function test_block_normalizer_accepts_flat_filament_block_shape(): void
    {
        $normalized = ShopPageBlockNormalizer::normalize([
            [
                'type' => 'rich_text',
                'heading' => 'تست',
                'body' => '<p>سلام</p>',
            ],
        ]);

        $this->assertCount(1, $normalized);
        $this->assertSame('rich_text', $normalized[0]['type']);
        $this->assertSame('تست', $normalized[0]['data']['heading']);
    }

    public function test_only_one_home_page_flag(): void
    {
        $first = ShopPage::query()->create([
            'title' => 'اول',
            'type' => ShopPageType::Home,
            'status' => ShopPageStatus::Draft,
            'is_home' => true,
            'blocks' => [],
        ]);

        ShopPage::query()->create([
            'title' => 'دوم',
            'type' => ShopPageType::Home,
            'status' => ShopPageStatus::Draft,
            'is_home' => true,
            'blocks' => [],
        ]);

        $this->assertFalse($first->fresh()->is_home);
    }

    public function test_home_page_builder_shows_latest_blog_posts_widget(): void
    {
        BlogPost::query()->create([
            'title' => 'راهنمای خرید لباس',
            'slug' => 'clothing-guide',
            'body' => 'متن مقاله',
            'status' => 'published',
            'published_at' => now(),
        ]);

        ShopPage::query()->create([
            'title' => 'خانه',
            'type' => ShopPageType::Home,
            'status' => ShopPageStatus::Published,
            'is_home' => true,
            'blocks' => [
                [
                    'type' => 'blog_posts',
                    'data' => [
                        'title' => 'از بلاگ ما',
                        'limit' => 4,
                    ],
                ],
            ],
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('از بلاگ ما', false)
            ->assertSee('راهنمای خرید لباس', false);
    }
}
