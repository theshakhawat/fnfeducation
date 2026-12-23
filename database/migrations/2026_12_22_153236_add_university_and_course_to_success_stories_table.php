<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Link stories to catalog universities and courses. The existing "university"
     * and "program" text columns stay as a snapshot of the names.
     */
    public function up(): void
    {
        Schema::table('success_stories', function (Blueprint $table) {
            $table->foreignId('university_id')->nullable()->after('country_id')->constrained()->nullOnDelete();
            $table->foreignId('course_id')->nullable()->after('university_id')->constrained()->nullOnDelete();
        });

        DB::table('success_stories')->whereNotNull('university')->orderBy('id')->each(function (object $story): void {
            $universityId = DB::table('universities')
                ->where('name', $story->university)
                ->when($story->country_id, fn ($query) => $query->where('country_id', $story->country_id))
                ->value('id');

            if (! $universityId) {
                return;
            }

            $courseId = $story->program
                ? DB::table('courses')->where('university_id', $universityId)->where('title', $story->program)->value('id')
                : null;

            DB::table('success_stories')->where('id', $story->id)->update(['university_id' => $universityId, 'course_id' => $courseId]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('success_stories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_id');
            $table->dropConstrainedForeignId('university_id');
        });
    }
};
