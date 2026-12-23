<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The site no longer has a student panel: every account is an admin.
 * Removes student accounts, course applications and the role column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('applications');

        if (Schema::hasColumn('consultations', 'user_id')) {
            Schema::table('consultations', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        if (Schema::hasColumn('users', 'role')) {
            DB::table('users')->where('role', '!=', 'admin')->delete();

            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['role']);
                $table->dropColumn('role');
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('admin')->index()->after('email');
        });

        Schema::table('consultations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->text('message')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });
    }
};
