<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\ProductPagePresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductVariantImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_variant_exposes_image_url_for_storefront(): void
    {
        $product = Product::factory()->create(['type' => ProductType::Variable]);

        ProductVariant::query()->create([
            'product_id' => $product->id,
            'name' => 'آبی / 49',
            'sku' => 'blue-49',
            'price' => 1000,
            'stock' => 1,
            'image_path' => 'products/variants/blue.jpg',
            'options' => ['color' => 'آبی', 'size' => '49'],
            'is_active' => true,
        ]);

        $product->load('activeVariants');
        $client = (new ProductPagePresenter($product))->variantsForClient();

        $this->assertNotEmpty($client[0]['image_url'] ?? null);
        $this->assertStringContainsString('blue.jpg', (string) $client[0]['image_url']);
    }
}