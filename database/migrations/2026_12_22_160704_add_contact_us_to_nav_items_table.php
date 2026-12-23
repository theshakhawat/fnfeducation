<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add the new Contact Us page to the end of an existing website menu
     * (a fresh install gets it from NavItemSeeder).
     */
    public function up(): void
    {
        if (DB::table('nav_items')->doesntExist() || DB::table('nav_items')->where('url', '/contact')->exists()) {
            return;
        }

        DB::table('nav_items')->insert([
            'label' => 'Contact Us',
            'url' => '/contact',
            'open_in_new_tab' => false,
            'sort_order' => (int) DB::table('nav_items')->max('sort_order') + 10,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('nav_items')->where('url', '/contact')->delete();
    }
};
