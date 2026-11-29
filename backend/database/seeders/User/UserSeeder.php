<?php

namespace Database\Seeders\User;

use App\Enums\User\RoleCode;
use App\Models\User\Role;
use App\Models\User\User;
use Illuminate\Database\Seeder;

/**
 * One demo user per role. Password for all of them: "password".
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RoleCode::cases() as $role) {
            User::query()->create([
                'username' => $role->value,
                'name' => ucfirst($role->value).' User',
                'email' => "{$role->value}@pharmacy.test",
                'password' => 'password',
                'role_id' => Role::idFor($role),
            ]);
        }
    }
}
