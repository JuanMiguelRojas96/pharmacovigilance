<?php

namespace Tests\Feature\Policies\AuditLog;

use App\Enums\User\RoleCode;
use App\Models\AuditLog\AuditLog;
use App\Models\User\Role;
use App\Models\User\User;
use App\Policies\AuditLog\AuditLogPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class AuditLogPolicyTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{RoleCode, bool}> */
    public static function roles(): array
    {
        return [
            'admin' => [RoleCode::Admin, true],
            'pharmacist' => [RoleCode::Pharmacist, false],
            'viewer' => [RoleCode::Viewer, false],
        ];
    }

    #[Test]
    #[TestDox('Is the policy Laravel discovers for the AuditLog model')]
    public function shouldBeDiscoveredForTheAuditLogModel(): void
    {
        $policy = Gate::getPolicyFor(AuditLog::class);

        $this->assertInstanceOf(AuditLogPolicy::class, $policy);
    }

    #[Test]
    #[DataProvider('roles')]
    #[TestDox('Lets a user with the $role role view the audit log: $allowed')]
    public function shouldAllowViewingTheAuditLogOnlyToAdmins(RoleCode $role, bool $allowed): void
    {
        $user = User::factory()->create(['role_id' => Role::idFor($role)]);

        $canView = $user->can('viewAny', AuditLog::class);

        $this->assertSame($allowed, $canView);
    }
}
