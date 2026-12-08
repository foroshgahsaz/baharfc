<?php

namespace App\Livewire\Shop;

use App\Models\Product;
use App\Services\CartService;
use Livewire\Attributes\On;
use Livewire\Component;

class AddToCart extends Component
{
    public int $productId;

    public int $quantity = 1;

    public ?int $productVariantId = null;

    public string $ui = 'default';

    public function mount(int $productId, string $ui = 'default'): void
    {
        $this->ui = $ui;
        $this->productId = $productId;
        $product = Product::query()->with('activeVariants')->findOrFail($productId);
        if ($product->isVariable() && $product->activeVariants->isNotEmpty()) {
            $this->productVariantId = $product->activeVariants->first()->id;
        }
    }

    public function add(CartService $cart): void
    {
        $product = Product::query()->where('is_active', true)->findOrFail($this->productId);

        if ($product->isVariable()) {
            if ($this->productVariantId === null || ! $product->activeVariants->contains('id', $this->productVariantId)) {
                $this->addError('variant', 'این واریانت ناموجود است.');

                return;
            }
        }

        try {
            $cart->add($product, $this->quantity, $this->productVariantId);
        } catch (\InvalidArgumentException $e) {
            $this->addError('variant', $e->getMessage());

            return;
        }

        $this->dispatch(
            'cart-updated',
            productId: $this->productId,
            productVariantId: $this->productVariantId,
        );
        $this->dispatch('cart-header-refresh');
    }

    public function incrementQuantity(): void
    {
        $this->quantity = min(99, $this->quantity + 1);
    }

    public function decrementQuantity(): void
    {
        $this->quantity = max(1, $this->quantity - 1);
    }

    #[On('product-variant-selected')]
    public function applyVariant(mixed $variantId = null): void
    {
        $this->productVariantId = $variantId !== null && $variantId !== '' ? (int) $variantId : null;
    }

    public function render()
    {
        $product = Product::query()->with('activeVariants')->findOrFail($this->productId);
        $canAddToCart = $this->canAddToCart($product);

        return view('livewire.shop.add-to-cart', [
            'product' => $product,
            'canAddToCart' => $canAddToCart,
        ]);
    }

    private function canAddToCart(Product $product): bool
    {
        if (! $product->is_active) {
            return false;
        }

        if (! $product->isVariable()) {
            return true;
        }

        if ($this->productVariantId === null) {
            return false;
        }

        return $product->activeVariants->contains('id', $this->productVariantId);
    }
}
