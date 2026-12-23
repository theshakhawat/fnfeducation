<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Courses an admin picks for the homepage "Popular courses" section (at most 8), and
     * success stories get an order for the homepage (their "is_featured" flag already exists).
     */
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('is_active');
            $table->unsignedSmallInteger('featured_order')->default(0)->after('is_featured');
        });

        Schema::table('success_stories', function (Blueprint $table) {
            $table->unsignedSmallInteger('featured_order')->default(0)->after('is_featured');
        });

        // The homepage showed 6 random courses; start with the first 6 active ones.
        DB::table('courses')->where('is_active', true)->orderBy('id')->limit(6)->pluck('id')
            ->each(fn (int $id, int $index) => DB::table('courses')->where('id', $id)->update(['is_featured' => true, 'featured_order' => ($index + 1) * 10]));

        // The homepage showed the first 3 stories (featured first); keep exactly those.
        $shown = DB::table('success_stories')->where('is_active', true)
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('id')
            ->limit(3)->pluck('id');

        DB::table('success_stories')->update(['is_featured' => false]);
        $shown->each(fn (int $id, int $index) => DB::table('success_stories')->where('id', $id)->update(['is_featured' => true, 'featured_order' => ($index + 1) * 10]));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['is_featured', 'featured_order']);
        });

        Schema::table('success_stories', function (Blueprint $table) {
            $table->dropColumn('featured_order');
        });
    }
};
