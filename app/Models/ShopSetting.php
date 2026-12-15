<?php

namespace App\Models;

use App\Support\ShopSmsConfig;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ShopSetting extends Model
{
    protected $fillable = [
        'site_name',
        'logo_wordmark',
        'logo_path',
        'site_description',
        'meta_description',
        'accent_color',
        'maintenance_enabled',
        'maintenance_message',
        'contact_phone',
        'contact_email',
        'contact_form_enabled',
        'contact_form_title',
        'contact_form_intro',
        'contact_form_success_message',
        'contact_form_show_phone',
        'contact_form_require_phone',
        'contact_form_show_subject',
        'contact_form_require_subject',
        'footer_text',
        'mobile_header_search_icon',
        'mobile_bottom_nav_enabled',
        'mobile_bottom_nav_items',
        'mobile_search_suggestions',
        'mobile_search_placeholder',
        'mobile_search_show_popular',
        'mobile_search_popular_title',
        'mobile_search_show_categories',
        'mobile_search_category_limit',
        'mobile_search_categories_title',
        'mobile_search_promo_enabled',
        'mobile_search_promo_badge',
        'mobile_search_promo_title',
        'mobile_search_promo_cta',
        'mobile_search_promo_url',
        'sms_driver',
        'sms_ippanel_api_key',
        'sms_ippanel_from_number',
        'sms_ippanel_base_url',
        'sms_otp_enabled',
        'sms_otp_pattern_code',
        'sms_otp_pattern_param',
        'sms_order_paid_enabled',
        'sms_order_paid_pattern_code',
        'sms_order_paid_param_order',
        'sms_order_paid_param_amount',
        'sms_order_shipped_enabled',
        'sms_order_shipped_pattern_code',
        'sms_order_shipped_param_order',
    ];

    protected function casts(): array
    {
        return [
            'maintenance_enabled' => 'boolean',
            'contact_form_enabled' => 'boolean',
            'contact_form_show_phone' => 'boolean',
            'contact_form_require_phone' => 'boolean',
            'contact_form_show_subject' => 'boolean',
            'contact_form_require_subject' => 'boolean',
            'mobile_header_search_icon' => 'boolean',
            'mobile_bottom_nav_enabled' => 'boolean',
            'mobile_bottom_nav_items' => 'array',
            'mobile_search_suggestions' => 'array',
            'mobile_search_show_popular' => 'boolean',
            'mobile_search_show_categories' => 'boolean',
            'mobile_search_category_limit' => 'integer',
            'mobile_search_promo_enabled' => 'boolean',
            'sms_ippanel_api_key' => 'encrypted',
            'sms_otp_enabled' => 'boolean',
            'sms_order_paid_enabled' => 'boolean',
            'sms_order_shipped_enabled' => 'boolean',
        ];
    }

    public static function current(): self
    {
        if (! Schema::hasTable('shop_settings')) {
            $model = new self;
            $model->exists = false;

            return $model;
        }

        // Do not cache the Eloquent model — serialized models break after deploy (Incomplete_Class).
        return static::query()->firstOrCreate([]);
    }

    public static function clearCache(): void
    {
        Cache::forget('shop_settings.singleton');
        Cache::forget('shop_settings.id');
        ShopSmsConfig::forget();
    }

    public function logoUrl(): ?string
    {
        if (blank($this->logo_path)) {
            return null;
        }

        return Storage::disk('public')->url($this->logo_path);
    }

    public function displaySiteName(): string
    {
        return filled($this->site_name) ? $this->site_name : (string) config('app.name');
    }

    public function displayWordmark(): string
    {
        return filled($this->logo_wordmark)
            ? $this->logo_wordmark
            : (string) config('shop.logo_wordmark', 'BAHARFC');
    }

    public function displayAccent(): string
    {
        return filled($this->accent_color)
            ? $this->accent_color
            : (string) config('shop.accent', '#462766');
    }
}
