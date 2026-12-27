<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Courses can accept several language tests. Saved IELTS scores are kept.
     */
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->json('language_tests')->nullable()->after('intakes');
        });

        DB::table('courses')->whereNotNull('ielts_score')->select(['id', 'ielts_score'])->eachById(function (object $course): void {
            DB::table('courses')->where('id', $course->id)->update([
                'language_tests' => json_encode([['test' => 'ielts', 'name' => null, 'score' => number_format((float) $course->ielts_score, 1)]]),
            ]);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('ielts_score');
        });
    }

    /**
     * Only IELTS scores can go back; other tests are lost.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->decimal('ielts_score', 2, 1)->nullable()->after('intakes');
        });

        DB::table('courses')->whereNotNull('language_tests')->select(['id', 'language_tests'])->eachById(function (object $course): void {
            $ielts = collect(json_decode($course->language_tests, true))->firstWhere('test', 'ielts');

            DB::table('courses')->where('id', $course->id)->update(['ielts_score' => $ielts['score'] ?? null]);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('language_tests');
        });
    }
};
