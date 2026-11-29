<?php

namespace Database\Factories\User;

use App\Enums\User\RoleCode;
use App\Models\User\Role;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'role_id' => fn () => Role::idFor(RoleCode::Pharmacist),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->withRole(RoleCode::Admin);
    }

    public function pharmacist(): static
    {
        return $this->withRole(RoleCode::Pharmacist);
    }

    public function viewer(): static
    {
        return $this->withRole(RoleCode::Viewer);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    private function withRole(RoleCode $code): static
    {
        return $this->state(fn () => ['role_id' => Role::idFor($code)]);
    }
}
