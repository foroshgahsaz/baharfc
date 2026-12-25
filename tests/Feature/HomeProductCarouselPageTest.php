<?php

namespace Tests\Feature;

use App\Enums\ShopPageStatus;
use App\Enums\ShopPageType;
use App\Models\Product;
use App\Models\ShopPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeProductCarouselPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_with_product_carousel_block_renders_without_missing_view(): void
    {
        $product = Product::factory()->create([
            'is_active' => true,
            'is_featured' => true,
        ]);

        ShopPage::query()->create([
            'title' => 'صفحه اصلی',
            'type' => ShopPageType::Home,
            'status' => ShopPageStatus::Published,
            'is_home' => true,
            'published_at' => now(),
            'blocks' => [
                [
                    'type' => 'product_carousel',
                    'data' => [
                        'title' => 'محصولات ویژه',
                        'subtitle' => 'جدید',
                        'source' => 'featured',
                        'limit' => 4,
                        'style' => 'style_1',
                    ],
                ],
            ],
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('home-carousel-style-1', false);
        $response->assertSee($product->name, false);
    }
}
