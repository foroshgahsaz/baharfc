<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('import_code', 64)->nullable()->after('slug');
            $table->unique('import_code');
        });

        Schema::create('product_excel_import_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('file_name')->nullable();
            $table->unsignedInteger('rows_total')->default(0);
            $table->unsignedInteger('variants_created')->default(0);
            $table->unsignedInteger('variants_updated')->default(0);
            $table->unsignedInteger('products_created')->default(0);
            $table->unsignedInteger('skipped')->default(0);
            $table->json('errors')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_excel_import_logs');

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['import_code']);
            $table->dropColumn('import_code');
        });
    }
};
