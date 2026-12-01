<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use App\Livewire\Shop\SearchBar;
use Tests\TestCase;

class SearchBarResultsTest extends TestCase
{
    use RefreshDatabase;

    public function test_autocomplete_results_include_product_thumbnail_url(): void
    {
        $product = Product::factory()->create([
            'name' => 'اسکرانچی طرح پاپیون',
            'slug' => 'scrunchie-bow',
            'is_active' => true,
        ]);

        Livewire::test(SearchBar::class)
            ->set('q', 'اسکر')
            ->assertSee('اسکرانچی طرح پاپیون')
            ->assertSee('search-results-thumb', false);

        $component = Livewire::test(SearchBar::class)
            ->set('q', 'اسکر');

        $html = $component->html();

        $this->assertStringContainsString('search-results-thumb', $html);
        $this->assertNotEmpty($component->get('results'));
        $this->assertArrayHasKey('image_url', $component->get('results')[0]);
    }
}