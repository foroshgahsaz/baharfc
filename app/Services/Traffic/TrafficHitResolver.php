<?php

namespace App\Services\Traffic;

use App\Enums\TrafficEntityType;
use Illuminate\Http\Request;

class TrafficHitResolver
{
    /**
     * @return array{type: TrafficEntityType, key: string}|null
     */
    public function resolve(Request $request): ?array
    {
        if (! $request->isMethod('GET')) {
            return null;
        }

        $route = $request->route();
        if ($route === null) {
            return null;
        }

        $name = $route->getName();

        return match ($name) {
            'home' => [
                'type' => TrafficEntityType::Page,
                'key' => 'home',
            ],
            'contact' => [
                'type' => TrafficEntityType::Page,
                'key' => 'contact',
            ],
            'blog.index' => [
                'type' => TrafficEntityType::Page,
                'key' => 'blog_index',
            ],
            'blog.show' => [
                'type' => TrafficEntityType::BlogPost,
                'key' => (string) $route->parameter('slug'),
            ],
            'blog.category' => [
                'type' => TrafficEntityType::Page,
                'key' => 'blog_category',
            ],
            'blog.tag' => [
                'type' => TrafficEntityType::Page,
                'key' => 'blog_tag',
            ],
            'blog.author' => [
                'type' => TrafficEntityType::Page,
                'key' => 'blog_author',
            ],
            'blog.archive' => [
                'type' => TrafficEntityType::Page,
                'key' => 'blog_archive',
            ],
            'blog.search' => [
                'type' => TrafficEntityType::Page,
                'key' => 'blog_search',
            ],
            'products.show' => [
                'type' => TrafficEntityType::Product,
                'key' => (string) $route->parameter('slug'),
            ],
            'categories.show' => [
                'type' => TrafficEntityType::Category,
                'key' => (string) $route->parameter('slug'),
            ],
            'products.index' => $this->resolveProductIndex($request),
            'shop.pages.show' => [
                'type' => TrafficEntityType::Page,
                'key' => 'shop_page:'.(string) $route->parameter('slug'),
            ],
            'cart.index' => [
                'type' => TrafficEntityType::Page,
                'key' => 'cart',
            ],
            'checkout.index', 'checkout.payment' => [
                'type' => TrafficEntityType::Page,
                'key' => 'checkout',
            ],
            'account.index' => [
                'type' => TrafficEntityType::Page,
                'key' => 'account',
            ],
            'login', 'register' => [
                'type' => TrafficEntityType::Page,
                'key' => $name,
            ],
            default => null,
        };
    }

    /**
     * @return array{type: TrafficEntityType, key: string}|null
     */
    private function resolveProductIndex(Request $request): array
    {
        $categorySlug = $request->string('category')->trim()->toString();
        if ($categorySlug !== '') {
            return [
                'type' => TrafficEntityType::Category,
                'key' => $categorySlug,
            ];
        }

        return [
            'type' => TrafficEntityType::Page,
            'key' => 'products_index',
        ];
    }
}
