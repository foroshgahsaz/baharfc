<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('traffic_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->timestamp('started_at');
            $table->timestamp('last_activity_at');
            $table->string('referrer', 500)->nullable();
            $table->string('referrer_host', 191)->nullable();
            $table->string('source', 32);
            $table->string('utm_source', 120)->nullable();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 191)->nullable();
            $table->string('device_type', 16)->default('unknown');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('landing_path', 500);
            $table->string('exit_path', 500)->nullable();
            $table->unsignedSmallInteger('hits_count')->default(0);
            $table->unsignedInteger('total_duration_seconds')->default(0);
            $table->timestamps();

            $table->index('started_at');
            $table->index('last_activity_at');
            $table->index('source');
            $table->index('referrer_host');
        });

        Schema::create('traffic_session_hits', function (Blueprint $table) {
            $table->id();
            $table->uuid('traffic_session_id');
            $table->timestamp('viewed_at');
            $table->string('path', 500);
            $table->string('entity_type', 32)->nullable();
            $table->string('entity_key', 191)->nullable();
            $table->unsignedSmallInteger('duration_seconds')->nullable();
            $table->timestamps();

            $table->foreign('traffic_session_id')
                ->references('id')
                ->on('traffic_sessions')
                ->cascadeOnDelete();

            $table->index(['traffic_session_id', 'viewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traffic_session_hits');
        Schema::dropIfExists('traffic_sessions');
    }
};
