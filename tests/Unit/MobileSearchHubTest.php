<?php

namespace Tests\Unit;

use App\Models\ShopSetting;
use App\Support\MobileSearchHub;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileSearchHubTest extends TestCase
{
    use RefreshDatabase;

    public function test_promo_url_resolves_relative_and_absolute_paths(): void
    {
        $this->assertSame(
            'https://example.test/sale',
            MobileSearchHub::resolvePromoUrl('https://example.test/sale'),
        );

        $this->assertStringEndsWith(
            '/products',
            MobileSearchHub::resolvePromoUrl('/products'),
        );
    }

    public function test_saved_shop_settings_drive_mobile_search_panel(): void
    {
        if (! Schema::hasColumn('shop_settings', 'mobile_search_promo_title')) {
            $this->markTestSkipped('Mobile search settings migration not applied.');
        }

        $setting = ShopSetting::current();
        $setting->fill([
            'mobile_search_suggestions' => ['مانتو مجلسی', 'کفش ورزشی'],
            'mobile_search_promo_enabled' => true,
            'mobile_search_promo_badge' => 'حراج زمستان',
            'mobile_search_promo_title' => 'تا ۵۰٪ تخفیف پوشاک',
            'mobile_search_promo_cta' => 'بریم خرید',
            'mobile_search_promo_url' => '/products?q=مانتو',
            'mobile_search_popular_title' => 'جستجوهای محبوب',
        ]);
        $setting->save();
        ShopSetting::clearCache();

        $data = MobileSearchHub::data();

        $this->assertSame(['مانتو مجلسی', 'کفش ورزشی'], $data['popular']);
        $this->assertSame('جستجوهای محبوب', $data['popular_title']);
        $this->assertSame('حراج زمستان', $data['promo']['badge']);
        $this->assertSame('تا ۵۰٪ تخفیف پوشاک', $data['promo']['title']);
        $this->assertSame('بریم خرید', $data['promo']['cta']);
        $this->assertStringContainsString('/products', $data['promo']['url']);
    }
}