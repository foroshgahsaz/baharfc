<?php

namespace App\Support;

use App\Models\ShopSetting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class SeoPresenter
{
    public function __construct(
        protected ?Model $model = null,
        protected ?string $title = null,
        protected ?string $description = null,
        protected ?string $image = null,
        protected ?string $url = null,
        protected string $type = 'website',
        protected ?string $robotsOverride = null,
    ) {}

    public static function for(?Model $model = null, array $overrides = []): self
    {
        $settings = ShopSetting::current();
        $siteName = filled($settings->site_name ?? null)
            ? (string) $settings->site_name
            : config('app.name', 'فروشگاه');

        $title = $overrides['title'] ?? null;
        $description = $overrides['description'] ?? null;
        $image = $overrides['image'] ?? null;
        $url = array_key_exists('url', $overrides) ? $overrides['url'] : null;
        $type = $overrides['type'] ?? 'website';
        $robotsOverride = isset($overrides['robots']) && is_string($overrides['robots'])
            ? $overrides['robots']
            : null;

        if ($model) {
            $title = $title ?: ($model->meta_title ?? $model->title ?? $model->name ?? $siteName);
            $description = $description ?: (
                $model->meta_description
                ?? $model->short_description
                ?? $model->excerpt
                ?? $settings->meta_description
                ?? null
            );
            $image = $image ?: self::resolveImage($model);
            $url = $model->canonical_url ?? $url;
        }

        $url = $url ?: url()->current();

        if (! $title) {
            $title = $siteName;
        }

        if (! $description) {
            $description = (string) ($settings->meta_description ?? 'فروشگاه آنلاین');
        }

        return new self($model, $title, $description, $image, $url, $type, $robotsOverride);
    }

    public function title(): string
    {
        return $this->title ?? config('app.name');
    }

    public function description(): string
    {
        return $this->description ?? '';
    }

    public function image(): ?string
    {
        return $this->image;
    }

    public function url(): string
    {
        return $this->url ?? url()->current();
    }

    public function type(): string
    {
        return $this->type;
    }

    public function robots(): string
    {
        if ($this->robotsOverride !== null && $this->robotsOverride !== '') {
            return $this->robotsOverride;
        }

        return $this->model?->robots ?? 'index,follow';
    }

    public function ogTitle(): string
    {
        return $this->model?->og_title ?? $this->title();
    }

    public function ogDescription(): string
    {
        return $this->model?->og_description ?? $this->description();
    }

    protected static function resolveImage(Model $model): ?string
    {
        if (! empty($model->og_image)) {
            return self::publicUrl((string) $model->og_image);
        }

        if (! empty($model->featured_image_path)) {
            return self::publicUrl((string) $model->featured_image_path);
        }

        if (! empty($model->image_path)) {
            return self::publicUrl((string) $model->image_path);
        }

        if (method_exists($model, 'images') && $model->relationLoaded('images') && $model->images->isNotEmpty()) {
            $path = $model->images->first()->path ?? null;

            return filled($path) ? self::publicUrl((string) $path) : null;
        }

        return null;
    }

    protected static function publicUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return Storage::disk('public')->url(ltrim($path, '/'));
    }
}