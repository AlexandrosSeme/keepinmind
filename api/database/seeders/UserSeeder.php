<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Development/staff accounts. Passwords are for local seeding only — change
 * them before any real deployment (see README).
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::query()->where('slug', Role::ADMIN)->firstOrFail();

        User::query()->updateOrCreate(
            ['email' => 'admin@melos.local'],
            [
                'password' => Hash::make('password'),
                'role_id' => $adminRole->id,
                'is_active' => true,
                'phone' => '+30 210 0000000',
            ],
        );
    }
}
