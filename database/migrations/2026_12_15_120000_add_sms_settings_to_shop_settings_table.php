<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_settings', function (Blueprint $table) {
            $table->string('sms_driver', 20)->nullable()->after('footer_text');
            $table->text('sms_ippanel_api_key')->nullable();
            $table->string('sms_ippanel_from_number', 30)->nullable();
            $table->string('sms_ippanel_base_url', 255)->nullable();

            $table->boolean('sms_otp_enabled')->default(true);
            $table->string('sms_otp_pattern_code', 80)->nullable();
            $table->string('sms_otp_pattern_param', 40)->default('code');

            $table->boolean('sms_order_paid_enabled')->default(true);
            $table->string('sms_order_paid_pattern_code', 80)->nullable();
            $table->string('sms_order_paid_param_order', 40)->default('order_number');
            $table->string('sms_order_paid_param_amount', 40)->default('amount');

            $table->boolean('sms_order_shipped_enabled')->default(true);
            $table->string('sms_order_shipped_pattern_code', 80)->nullable();
            $table->string('sms_order_shipped_param_order', 40)->default('order_number');
        });
    }

    public function down(): void
    {
        Schema::table('shop_settings', function (Blueprint $table) {
            $table->dropColumn([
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
            ]);
        });
    }
};
