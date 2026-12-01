<?php

namespace Tests\Feature\Policies\Alert;

use App\Enums\User\RoleCode;
use App\Models\Alert\Alert;
use App\Models\User\Role;
use App\Models\User\User;
use App\Policies\Alert\AlertPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class AlertPolicyTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{RoleCode, bool}> */
    public static function roles(): array
    {
        return [
            'admin' => [RoleCode::Admin, true],
            'pharmacist' => [RoleCode::Pharmacist, true],
            'viewer' => [RoleCode::Viewer, false],
        ];
    }

    #[Test]
    #[TestDox('Is the policy Laravel discovers for the Alert model')]
    public function shouldBeDiscoveredForTheAlertModel(): void
    {
        $policy = Gate::getPolicyFor(Alert::class);

        $this->assertInstanceOf(AlertPolicy::class, $policy);
    }

    #[Test]
    #[DataProvider('roles')]
    #[TestDox('Lets a user with the $role role send alerts: $allowed')]
    public function shouldAllowSendingAlertsOnlyToRecallOperators(RoleCode $role, bool $allowed): void
    {
        $user = User::factory()->create(['role_id' => Role::idFor($role)]);

        $canSend = $user->can('create', Alert::class);

        $this->assertSame($allowed, $canSend);
    }
}
