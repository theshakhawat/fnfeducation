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
        Schema::create('success_stories', function (Blueprint $table) {
            $table->id();
            $table->string('student_name');
            $table->foreignId('country_id')->nullable()->constrained()->nullOnDelete();
            $table->string('university')->nullable();
            $table->string('program')->nullable();
            $table->string('intake', 50)->nullable();
            $table->string('headline', 200);
            $table->text('story')->nullable();
            $table->string('photo')->nullable();
            $table->json('gallery')->nullable();
            $table->string('video')->nullable();
            $table->string('video_url')->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('success_stories');
    }
};
