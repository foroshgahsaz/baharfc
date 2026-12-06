<?php

namespace App\Support;

final class ShopPageWidgetSection
{
    public function __construct(
        public string $title = '',
        public ?string $subtitle = null,
        public string $moreLabel = 'محصولات بیشتر',
        public ?string $moreUrl = null,
        public ?string $categorySlug = null,
    ) {}

    public function moreLinkUrl(): string
    {
        if (filled($this->moreUrl)) {
            return $this->moreUrl;
        }

        if (filled($this->categorySlug)) {
            return route('categories.show', $this->categorySlug);
        }

        return route('products.index');
    }

    public function moreLinkLabel(): string
    {
        return filled($this->moreLabel) ? $this->moreLabel : 'محصولات بیشتر';
    }
}