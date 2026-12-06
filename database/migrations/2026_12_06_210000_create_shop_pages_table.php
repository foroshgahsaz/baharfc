<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->nullable()->unique();
            $table->string('type', 32);
            $table->string('status', 32)->default('draft');
            $table->boolean('is_home')->default(false);
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->json('blocks')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique('category_id');
            $table->index(['type', 'status']);
            $table->index(['is_home', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_pages');
    }
};