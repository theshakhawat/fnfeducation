<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Universities an admin picks for the homepage "Partner universities" section (at most 8).
     */
    public function up(): void
    {
        Schema::table('universities', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('is_active');
            $table->unsignedSmallInteger('featured_order')->default(0)->after('is_featured');
        });

        // Keep the homepage as it was: feature the 8 best-ranked active universities.
        DB::table('universities')
            ->where('is_active', true)
            ->orderByRaw('world_ranking is null, world_ranking asc')
            ->limit(8)
            ->pluck('id')
            ->each(fn (int $id, int $index) => DB::table('universities')
                ->where('id', $id)
                ->update(['is_featured' => true, 'featured_order' => ($index + 1) * 10]));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('universities', function (Blueprint $table) {
            $table->dropColumn(['is_featured', 'featured_order']);
        });
    }
};
