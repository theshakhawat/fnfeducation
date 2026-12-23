<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Countries an admin picks for the homepage "Study destinations" section (at most 8).
     */
    public function up(): void
    {
        Schema::table('countries', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('is_active');
            $table->unsignedSmallInteger('featured_order')->default(0)->after('is_featured');
        });

        // Keep the homepage as it was: feature the 8 active countries with the most universities.
        DB::table('countries')
            ->where('is_active', true)
            ->select('countries.id')
            ->selectSub(DB::table('universities')->selectRaw('count(*)')->whereColumn('universities.country_id', 'countries.id'), 'universities_count')
            ->orderByDesc('universities_count')
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->each(fn (object $country, int $index) => DB::table('countries')
                ->where('id', $country->id)
                ->update(['is_featured' => true, 'featured_order' => ($index + 1) * 10]));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('countries', function (Blueprint $table) {
            $table->dropColumn(['is_featured', 'featured_order']);
        });
    }
};
