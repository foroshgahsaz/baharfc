<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('home_section_product');
        Schema::dropIfExists('home_sections');
    }

    public function down(): void
    {
        // بازیابی از migration اصلی در صورت نیاز
    }
};