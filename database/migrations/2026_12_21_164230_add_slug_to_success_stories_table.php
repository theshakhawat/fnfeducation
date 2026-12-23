<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('success_stories', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('student_name');
        });

        DB::table('success_stories')->orderBy('id')->get(['id', 'student_name'])->each(function (object $story): void {
            $base = Str::slug($story->student_name) ?: 'story';
            $slug = $base;
            $suffix = 2;

            while (DB::table('success_stories')->where('slug', $slug)->exists()) {
                $slug = "{$base}-".$suffix++;
            }

            DB::table('success_stories')->where('id', $story->id)->update(['slug' => $slug]);
        });

        Schema::table('success_stories', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('success_stories', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
