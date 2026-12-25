<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (! Schema::hasColumn('products', 'meta_keywords')) {
                    $table->string('meta_keywords')->nullable()->after('meta_description');
                }
                if (! Schema::hasColumn('products', 'focus_keyword')) {
                    $table->string('focus_keyword')->nullable()->after('meta_keywords');
                }
                if (! Schema::hasColumn('products', 'og_title')) {
                    $table->string('og_title')->nullable()->after('focus_keyword');
                }
                if (! Schema::hasColumn('products', 'og_description')) {
                    $table->string('og_description', 500)->nullable()->after('og_title');
                }
                if (! Schema::hasColumn('products', 'og_image')) {
                    $table->string('og_image')->nullable()->after('og_description');
                }
                if (! Schema::hasColumn('products', 'canonical_url')) {
                    $table->string('canonical_url')->nullable()->after('og_image');
                }
                if (! Schema::hasColumn('products', 'robots')) {
                    $table->string('robots', 50)->default('index,follow')->after('canonical_url');
                }
            });
        }

        if (Schema::hasTable('blog_posts')) {
            Schema::table('blog_posts', function (Blueprint $table) {
                if (! Schema::hasColumn('blog_posts', 'meta_keywords')) {
                    $table->string('meta_keywords')->nullable()->after('meta_description');
                }
                if (! Schema::hasColumn('blog_posts', 'focus_keyword')) {
                    $table->string('focus_keyword')->nullable()->after('meta_keywords');
                }
                if (! Schema::hasColumn('blog_posts', 'og_title')) {
                    $table->string('og_title')->nullable()->after('focus_keyword');
                }
                if (! Schema::hasColumn('blog_posts', 'og_description')) {
                    $table->string('og_description', 500)->nullable()->after('og_title');
                }
                if (! Schema::hasColumn('blog_posts', 'og_image')) {
                    $table->string('og_image')->nullable()->after('og_description');
                }
                if (! Schema::hasColumn('blog_posts', 'canonical_url')) {
                    $table->string('canonical_url')->nullable()->after('og_image');
                }
                if (! Schema::hasColumn('blog_posts', 'robots')) {
                    $table->string('robots', 50)->default('index,follow')->after('canonical_url');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                $cols = array_filter([
                    'robots', 'canonical_url', 'og_image', 'og_description', 'og_title',
                    'focus_keyword', 'meta_keywords',
                ], fn (string $c) => Schema::hasColumn('products', $c));

                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('blog_posts')) {
            Schema::table('blog_posts', function (Blueprint $table) {
                $cols = array_filter([
                    'robots', 'canonical_url', 'og_image', 'og_description', 'og_title',
                    'focus_keyword', 'meta_keywords',
                ], fn (string $c) => Schema::hasColumn('blog_posts', $c));

                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};