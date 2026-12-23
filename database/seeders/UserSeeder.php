<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@fnfeducation.com'], [
            'name' => 'FNF Admin',
            'password' => 'password',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }
}
