<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Students can report any language test, not only IELTS. Saved IELTS scores are kept.
     */
    public function up(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            $table->string('language_test', 20)->nullable()->after('result');
            $table->string('language_test_name', 60)->nullable()->after('language_test');
            $table->string('language_test_score', 20)->nullable()->after('language_test_name');
        });

        DB::table('consultations')->where('has_ielts', true)->select(['id', 'ielts_score'])->eachById(function (object $consultation): void {
            DB::table('consultations')->where('id', $consultation->id)->update([
                'language_test' => 'ielts',
                'language_test_score' => $consultation->ielts_score === null ? null : number_format((float) $consultation->ielts_score, 1),
            ]);
        });

        Schema::table('consultations', function (Blueprint $table) {
            $table->dropColumn(['has_ielts', 'ielts_score']);
        });
    }

    /**
     * Only IELTS scores can go back; other tests are lost.
     */
    public function down(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            $table->boolean('has_ielts')->default(false)->after('result');
            $table->decimal('ielts_score', 2, 1)->nullable()->after('has_ielts');
        });

        DB::table('consultations')->where('language_test', 'ielts')->select(['id', 'language_test_score'])->eachById(function (object $consultation): void {
            DB::table('consultations')->where('id', $consultation->id)->update(['has_ielts' => true, 'ielts_score' => $consultation->language_test_score]);
        });

        Schema::table('consultations', function (Blueprint $table) {
            $table->dropColumn(['language_test', 'language_test_name', 'language_test_score']);
        });
    }
};
