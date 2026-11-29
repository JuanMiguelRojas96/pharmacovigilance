<?php

namespace Tests\Feature\Models\User;

use App\Enums\User\RoleCode;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestDox('Reports having the role it was assigned')]
    public function shouldHaveTheRoleItWasAssigned(): void
    {
        $user = User::factory()->viewer()->create();

        $this->assertTrue($user->hasRole(RoleCode::Viewer));
    }

    #[Test]
    #[TestDox('Matches when any of the given roles is its own')]
    public function shouldMatchWhenAnyOfTheGivenRolesIsItsOwn(): void
    {
        $user = User::factory()->pharmacist()->create();

        $this->assertTrue($user->hasRole(RoleCode::Admin, RoleCode::Pharmacist));
    }

    #[Test]
    #[TestDox('Does not match roles it was not assigned')]
    public function shouldNotHaveARoleItWasNotAssigned(): void
    {
        $user = User::factory()->viewer()->create();

        $this->assertFalse($user->hasRole(RoleCode::Admin, RoleCode::Pharmacist));
    }

    #[Test]
    #[TestDox('Never exposes the password or remember token when serialized')]
    public function shouldNeverExposePasswordWhenSerialized(): void
    {
        $user = User::factory()->create();

        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());
    }
}
