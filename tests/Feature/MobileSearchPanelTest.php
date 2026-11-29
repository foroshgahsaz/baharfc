<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileSearchPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_includes_mobile_search_panel_markup(): void
    {
        Category::query()->create([
            'name' => 'زنانه',
            'slug' => 'women',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('mobile-search-panel', $html);
        $this->assertStringContainsString('جستجوهای پر تکرار', $html);
        $this->assertStringContainsString('mobile-search-panel-categories', $html);
    }
}