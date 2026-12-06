<?php

namespace App\Http\Controllers\Shop;

use App\Enums\ShopPageType;
use App\Http\Controllers\Controller;
use App\Models\ShopSetting;
use App\Services\Shop\ResolveShopPageBlocks;
use App\Support\Shop\ShopPageLocator;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function __construct(
        protected ResolveShopPageBlocks $pageBlocks,
    ) {}

    public function __invoke(): View
    {
        $settings = ShopSetting::current();
        abort_unless($settings->contact_form_enabled, 404);

        $shopPage = ShopPageLocator::publishedSystem(ShopPageType::Contact);
        if ($shopPage !== null) {
            $blocks = $this->pageBlocks->hydrate($shopPage->blocks ?? [], [
                'contact' => [
                    'settings' => $settings,
                ],
            ]);

            return view('shop.page-builder.show', [
                'shopPage' => $shopPage,
                'blocks' => $blocks,
                'mainClass' => 'container shop-page-builder',
                'title' => $shopPage->title ?: ($settings->contact_form_title ?: 'تماس با ما'),
                'pageMetaDescription' => $shopPage->meta_description,
            ]);
        }

        return view('shop.contact', [
            'settings' => $settings,
            'title' => $settings->contact_form_title ?: 'تماس با ما',
        ]);
    }
}