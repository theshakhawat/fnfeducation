<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->uuid('visitor_key')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip', 45);
            $table->char('country_code', 2)->nullable()->index();
            $table->string('country', 80)->nullable();
            $table->string('region', 80)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('isp', 150)->nullable();
            $table->string('device', 20);
            $table->string('os', 40)->nullable();
            $table->string('browser', 40)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('referrer', 500)->nullable();
            $table->string('landing_page', 500);
            $table->string('last_page', 500);
            $table->unsignedInteger('page_views')->default(1);
            $table->timestamp('located_at')->nullable();
            // useCurrent() stops older MySQL/MariaDB from adding "ON UPDATE CURRENT_TIMESTAMP".
            $table->timestamp('first_seen_at')->useCurrent()->index();
            $table->timestamp('last_seen_at')->useCurrent()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visitors');
    }
};
