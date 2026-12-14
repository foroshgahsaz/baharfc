<?php

namespace Tests\Feature;

use App\Enums\TrafficEntityType;
use App\Models\AdminRole;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Product;
use App\Models\TrafficDailyStat;
use App\Models\TrafficSession;
use App\Models\TrafficSessionHit;
use App\Models\User;
use Database\Seeders\AdminRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TrafficStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_page_records_view(): void
    {
        Product::factory()->create([
            'slug' => 'tracked-shirt',
            'is_active' => true,
        ]);

        $this->get(route('products.show', 'tracked-shirt'))->assertOk();

        $this->assertDatabaseHas('traffic_daily_stats', [
            'entity_type' => TrafficEntityType::Product->value,
            'entity_key' => 'tracked-shirt',
            'views' => 1,
        ]);
    }

    public function test_blog_post_and_home_are_tracked(): void
    {
        BlogPost::query()->create([
            'title' => 'مقاله',
            'slug' => 'stat-post',
            'body' => 'متن',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get(route('blog.show', 'stat-post'))->assertOk();
        $this->get(route('home'))->assertOk();

        $this->assertDatabaseHas('traffic_daily_stats', [
            'entity_type' => TrafficEntityType::BlogPost->value,
            'entity_key' => 'stat-post',
        ]);

        $this->assertDatabaseHas('traffic_daily_stats', [
            'entity_type' => TrafficEntityType::Page->value,
            'entity_key' => 'home',
        ]);
    }

    public function test_category_listing_tracked_separately_from_products_index(): void
    {
        Category::query()->create([
            'name' => 'زنانه',
            'slug' => 'women',
            'is_active' => true,
        ]);

        $this->get(route('products.index'))->assertOk();
        $this->get(route('products.index', ['category' => 'women']))->assertOk();

        $this->assertDatabaseHas('traffic_daily_stats', [
            'entity_type' => TrafficEntityType::Page->value,
            'entity_key' => 'products_index',
        ]);

        $this->assertDatabaseHas('traffic_daily_stats', [
            'entity_type' => TrafficEntityType::Category->value,
            'entity_key' => 'women',
        ]);
    }

    public function test_cached_product_page_still_records_view(): void
    {
        Product::factory()->create([
            'slug' => 'cached-product',
            'is_active' => true,
        ]);

        $first = $this->get(route('products.show', 'cached-product'))->assertOk();
        $this->assertSame('MISS', $first->headers->get('X-Page-Cache'));

        $second = $this->get(route('products.show', 'cached-product'))->assertOk();
        $this->assertSame('HIT', $second->headers->get('X-Page-Cache'));

        $views = (int) TrafficDailyStat::query()
            ->where('entity_type', TrafficEntityType::Product->value)
            ->where('entity_key', 'cached-product')
            ->value('views');

        $this->assertSame(2, $views);
    }

    public function test_visit_creates_session_with_referrer_source(): void
    {
        $this->withHeader('Referer', 'https://www.google.com/search?q=test')
            ->get(route('home'))
            ->assertOk();

        $this->assertDatabaseCount('traffic_sessions', 1);
        $session = TrafficSession::query()->first();
        $this->assertSame('organic_search', $session->source->value);
        $this->assertSame('www.google.com', $session->referrer_host);
        $this->assertDatabaseHas('traffic_session_hits', [
            'traffic_session_id' => $session->id,
            'path' => '/',
        ]);
    }

    public function test_second_page_in_same_session_records_journey(): void
    {
        Product::factory()->create([
            'slug' => 'journey-product',
            'is_active' => true,
        ]);

        $this->get(route('home'))->assertOk();
        $session = TrafficSession::query()->firstOrFail();

        $this->withUnencryptedCookie('bahar_tr_visit', $session->id)
            ->get(route('products.show', 'journey-product'))
            ->assertOk();

        $this->assertSame(1, TrafficSession::query()->count());
        $session = $session->fresh();
        $this->assertSame(2, $session->hits_count);
        $this->assertSame(2, TrafficSessionHit::query()->where('traffic_session_id', $session->id)->count());
    }

    public function test_traffic_ping_extends_last_page_duration(): void
    {
        $this->get(route('home'))->assertOk();
        $session = TrafficSession::query()->firstOrFail();
        $hit = TrafficSessionHit::query()->where('traffic_session_id', $session->id)->firstOrFail();

        $this->call(
            'POST',
            route('traffic.ping'),
            [],
            ['bahar_tr_visit' => $session->id],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            json_encode(['seconds' => 45], JSON_THROW_ON_ERROR),
        )->assertNoContent();

        $this->assertSame(45, (int) $hit->fresh()->duration_seconds);
    }

    public function test_traffic_report_renders_with_session_analytics_data(): void
    {
        $this->seed(AdminRoleSeeder::class);

        $sessionId = (string) Str::uuid();
        TrafficSession::query()->create([
            'id' => $sessionId,
            'started_at' => now(),
            'last_activity_at' => now(),
            'source' => 'organic_search',
            'referrer_host' => 'www.google.com',
            'device_type' => 'mobile',
            'landing_path' => '/',
            'exit_path' => '/products',
            'hits_count' => 2,
            'total_duration_seconds' => 120,
        ]);

        TrafficSessionHit::query()->create([
            'traffic_session_id' => $sessionId,
            'viewed_at' => now(),
            'path' => '/',
            'entity_type' => 'page',
            'entity_key' => 'home',
        ]);

        $manager = User::factory()->create([
            'is_admin' => false,
            'admin_role_id' => AdminRole::query()->where('slug', 'shop_manager')->value('id'),
        ]);

        $this->actingAs($manager)
            ->get('/admin/traffic-statistics')
            ->assertOk()
            ->assertSee('بازدیدکننده یکتا')
            ->assertSee('www.google.com');
    }

    public function test_shop_manager_can_open_traffic_report(): void
    {
        $this->seed(AdminRoleSeeder::class);

        $manager = User::factory()->create([
            'is_admin' => false,
            'admin_role_id' => AdminRole::query()->where('slug', 'shop_manager')->value('id'),
        ]);

        $this->actingAs($manager)
            ->get('/admin/traffic-statistics')
            ->assertOk();
    }
}
