<?php

namespace App\Models;

use App\Enums\ShopPageStatus;
use App\Enums\ShopPageType;
use App\Support\Shop\ShopPageBlockNormalizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopPage extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'type',
        'status',
        'is_home',
        'category_id',
        'blocks',
        'meta_description',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ShopPageType::class,
            'status' => ShopPageStatus::class,
            'blocks' => 'array',
            'is_home' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ShopPage $page): void {
            if ($page->type === ShopPageType::Home) {
                $page->is_home = true;
                $page->category_id = null;
                $page->slug = null;
            }

            if ($page->type === ShopPageType::Category) {
                $page->is_home = false;
                $page->slug = null;
            }

            if ($page->type === ShopPageType::Static) {
                $page->is_home = false;
                $page->category_id = null;
            }

            if ($page->type->isSingleton()) {
                $page->category_id = null;
                $page->slug = null;

                if ($page->type === ShopPageType::Home) {
                    $page->is_home = true;
                }
            }

            if ($page->type === ShopPageType::Home) {
                static::query()
                    ->when($page->exists, fn (Builder $query) => $query->whereKeyNot($page->getKey()))
                    ->where('is_home', true)
                    ->update(['is_home' => false]);
            }

            if ($page->status === ShopPageStatus::Published && $page->type->isSingleton() && $page->type !== ShopPageType::Home) {
                static::query()
                    ->when($page->exists, fn (Builder $query) => $query->whereKeyNot($page->getKey()))
                    ->where('type', $page->type)
                    ->where('status', ShopPageStatus::Published)
                    ->update(['status' => ShopPageStatus::Draft]);
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @param  Builder<ShopPage>  $query
     * @return Builder<ShopPage>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', ShopPageStatus::Published)
            ->where(function (Builder $statusQuery): void {
                $statusQuery
                    ->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    /**
     * @param  Builder<ShopPage>  $query
     * @return Builder<ShopPage>
     */
    public function scopePublishedHome(Builder $query): Builder
    {
        return $query->published()->where('is_home', true);
    }

    public function isPublished(): bool
    {
        if ($this->status !== ShopPageStatus::Published) {
            return false;
        }

        return $this->published_at === null || $this->published_at->lte(now());
    }

    public function hasBlocks(): bool
    {
        return ShopPageBlockNormalizer::hasRenderableBlocks($this->blocks);
    }

    public function storefrontUrl(): ?string
    {
        return match ($this->type) {
            ShopPageType::Home => route('home'),
            ShopPageType::Static => filled($this->slug)
                ? route('shop.pages.show', $this->slug)
                : null,
            ShopPageType::Category => $this->category?->slug
                ? route('categories.show', $this->category->slug)
                : null,
            ShopPageType::BlogIndex => route('blog.index'),
            ShopPageType::ProductsIndex => route('products.index'),
            ShopPageType::Contact => route('contact'),
        };
    }
}
