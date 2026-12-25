<?php

namespace App\Providers;

use App\Contracts\SmsSender;
use App\Models\Order;
use App\Observers\OrderObserver;
use App\Services\CartService;
use App\Services\IppanelSmsSender;
use App\Services\LogSmsSender;
use App\Services\Payment\PaymentConfiguration;
use App\Support\AdminBar\AdminBarBuilder;
use App\Support\FrameworkWritablePaths;
use App\Support\MobileSearchHub;
use App\Support\PersistentBackupStorage;
use App\Support\PersistentLogStorage;
use App\Support\PublicUploadStorage;
use App\Support\ShopAppearance;
use App\Support\ShopMenu;
use App\Support\ShopMobileNav;
use App\Support\ShopSmsConfig;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SmsSender::class, function ($app): SmsSender {
            if (ShopSmsConfig::resolve()->usesIppanel()) {
                return $app->make(IppanelSmsSender::class);
            }

            return $app->make(LogSmsSender::class);
        });
        $this->app->singleton(PaymentConfiguration::class);
    }

    public function boot(): void
    {
        FilamentAsset::register([
            Js::make(
                'rich-content-plugins/shop-font-size',
                resource_path('js/filament/rich-content-plugins/shop-font-size.js'),
            )->loadedOnRequest(),
        ]);

        if (! $this->app->runningUnitTests()) {
            static $storageSymlinkChecked = false;
            if (! $storageSymlinkChecked) {
                $storageSymlinkChecked = true;
                PersistentLogStorage::ensureLogsDirectory();
                PersistentLogStorage::ensureStorageLogsSymlink();
                FrameworkWritablePaths::ensurePresent();
                PersistentBackupStorage::ensureBackupsDirectory();
                PublicUploadStorage::ensurePublicSymlink();
            }
        }

        if ($this->app->environment('production')) {
            $appUrl = (string) config('app.url');

            if (str_starts_with($appUrl, 'https://')) {
                URL::forceScheme('https');
            }
        }

        Schema::defaultStringLength(191);

        // Legacy cache key stored serialized ShopSetting models and caused 500 after deploy.
        try {
            Cache::forget('shop_settings.singleton');
        } catch (\Throwable) {
            // Never abort bootstrap when cache (e.g. Redis) is temporarily unavailable.
        }

        View::composer(['layouts.shop', 'components.shop.site-header', 'components.shop.home-category-strip'], function ($view): void {
            $view->with('shopSiteName', ShopAppearance::siteName());
            $view->with('shopWordmark', ShopAppearance::wordmark());
            $view->with('shopLogoUrl', ShopAppearance::logoUrl());
            $view->with('shopAccent', ShopAppearance::accentColor());
            $settings = ShopAppearance::settings();
            $view->with('shopMetaDescription', $settings->meta_description);
            $view->with('shopFooterText', $settings->footer_text);
            $view->with('shopContactEnabled', (bool) ($settings->contact_form_enabled ?? true));
        });

        $shareHeaderMenu = function ($view): void {
            $data = $view->getData();
            $items = $data['headerMenuItems'] ?? null;
            if ($items instanceof Collection && $items->isNotEmpty()) {
                return;
            }

            try {
                $view->with('headerMenuItems', ShopMenu::headerItems());
            } catch (\Throwable) {
                $view->with('headerMenuItems', collect());
            }

            try {
                $view->with('mobileSearchIconEnabled', ShopMobileNav::mobileSearchIconEnabled());
                $view->with('mobileBottomNavEnabled', ShopMobileNav::bottomNavEnabled());
                $view->with('mobileBottomNavItems', ShopMobileNav::resolvedBottomNavItems());
            } catch (\Throwable) {
                $view->with('mobileSearchIconEnabled', true);
                $view->with('mobileBottomNavEnabled', false);
                $view->with('mobileBottomNavItems', []);
            }
        };

        View::composer(['components.shop.site-header', 'layouts.shop'], $shareHeaderMenu);

        View::composer('layouts.shop', function ($view): void {
            try {
                $bottomEnabled = ShopMobileNav::bottomNavEnabled();
                $bottomItems = ShopMobileNav::resolvedBottomNavItems();
                $view->with('mobileBottomNavEnabled', $bottomEnabled && $bottomItems !== []);
                $view->with('mobileBottomNavItems', $bottomItems);
            } catch (\Throwable) {
                $view->with('mobileBottomNavEnabled', true);
                $view->with('mobileBottomNavItems', ShopMobileNav::resolvedBottomNavItems());
            }

            try {
                $view->with('mobileSearchHub', MobileSearchHub::data());
            } catch (\Throwable) {
                $view->with('mobileSearchHub', [
                    'popular' => [],
                    'categories' => collect(),
                    'site_name' => config('app.name'),
                    'search_placeholder' => 'جستجوی محصولات ...',
                    'show_popular' => true,
                    'show_categories' => true,
                    'popular_title' => 'جستجوهای پر تکرار',
                    'categories_title' => 'دسته‌بندی‌ها',
                    'promo' => ['enabled' => false],
                ]);
            }

            $cart = app(CartService::class);
            $view->with('cartItemCount', $cart->itemCount());
            $view->with('cartSubtotal', $cart->subtotal());

            $view->with('adminBar', app(AdminBarBuilder::class)->forShop(request()));
        });

        Event::listen(Login::class, function (Login $event): void {
            app(CartService::class)->mergeGuestCartIntoUser($event->user);
        });

        RateLimiter::for('payment-callbacks', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        RateLimiter::for('auth-pages', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        RateLimiter::for('checkout', function (Request $request) {
            $key = $request->user()?->id ?: $request->ip();

            return Limit::perMinute(15)->by((string) $key);
        });

        RateLimiter::for('traffic-ping', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        Order::observe(OrderObserver::class);
    }
}
