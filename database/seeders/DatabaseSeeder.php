<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'kokonacci@gmail.com'],
            [
                'name' => 'anton',
                'password' => '12345678',          // hashed by the model cast
                'role' => 'super_admin',
                'status' => 'active',
                'quota_bytes' => 50 * 1073741824,
                'email_verified_at' => now(),
            ],
        );
    }
}
