<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Livewire\Shop\AddToCart;
use App\Livewire\Shop\ProductPriceBox;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductVariantSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_add_to_cart_rejects_missing_variant_combination(): void
    {
        $product = Product::factory()->create([
            'type' => ProductType::Variable,
            'is_active' => true,
        ]);

        ProductVariant::query()->create([
            'product_id' => $product->id,
            'name' => 'آبی / 49',
            'sku' => 'v-49',
            'price' => 70_000_000,
            'stock' => 3,
            'options' => ['color' => 'آبی', 'size' => '49'],
            'is_active' => true,
        ]);

        Livewire::test(AddToCart::class, ['productId' => $product->id, 'ui' => 'product-page'])
            ->set('productVariantId', null)
            ->call('add')
            ->assertHasErrors('variant');
    }

    public function test_price_box_shows_unavailable_message_without_variant(): void
    {
        $product = Product::factory()->create([
            'type' => ProductType::Variable,
            'is_active' => true,
        ]);

        ProductVariant::query()->create([
            'product_id' => $product->id,
            'name' => 'آبی / 49',
            'sku' => 'v-49',
            'price' => 70_000_000,
            'stock' => 3,
            'options' => ['color' => 'آبی', 'size' => '49'],
            'is_active' => true,
        ]);

        Livewire::test(ProductPriceBox::class, ['productId' => $product->id])
            ->set('productVariantId', null)
            ->assertSee('این واریانت ناموجود است');
    }
}