<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('shop_settings')) {
            return;
        }

        Schema::table('shop_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('shop_settings', 'mobile_search_suggestions')) {
                $table->json('mobile_search_suggestions')->nullable();
            }
            if (! Schema::hasColumn('shop_settings', 'mobile_search_placeholder')) {
                $table->string('mobile_search_placeholder', 255)->nullable();
            }
            if (! Schema::hasColumn('shop_settings', 'mobile_search_show_popular')) {
                $table->boolean('mobile_search_show_popular')->default(true);
            }
            if (! Schema::hasColumn('shop_settings', 'mobile_search_popular_title')) {
                $table->string('mobile_search_popular_title', 120)->nullable();
            }
            if (! Schema::hasColumn('shop_settings', 'mobile_search_show_categories')) {
                $table->boolean('mobile_search_show_categories')->default(true);
            }
            if (! Schema::hasColumn('shop_settings', 'mobile_search_category_limit')) {
                $table->unsignedTinyInteger('mobile_search_category_limit')->default(12);
            }
            if (! Schema::hasColumn('shop_settings', 'mobile_search_categories_title')) {
                $table->string('mobile_search_categories_title', 120)->nullable();
            }
            if (! Schema::hasColumn('shop_settings', 'mobile_search_promo_enabled')) {
                $table->boolean('mobile_search_promo_enabled')->default(true);
            }
            if (! Schema::hasColumn('shop_settings', 'mobile_search_promo_badge')) {
                $table->string('mobile_search_promo_badge', 80)->nullable();
            }
            if (! Schema::hasColumn('shop_settings', 'mobile_search_promo_title')) {
                $table->string('mobile_search_promo_title', 255)->nullable();
            }
            if (! Schema::hasColumn('shop_settings', 'mobile_search_promo_cta')) {
                $table->string('mobile_search_promo_cta', 80)->nullable();
            }
            if (! Schema::hasColumn('shop_settings', 'mobile_search_promo_url')) {
                $table->string('mobile_search_promo_url', 500)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('shop_settings')) {
            return;
        }

        Schema::table('shop_settings', function (Blueprint $table): void {
            $columns = [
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
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('shop_settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};