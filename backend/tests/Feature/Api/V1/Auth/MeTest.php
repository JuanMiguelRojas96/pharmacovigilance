<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Enums\User\RoleCode;
use App\Models\User\Role;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class MeTest extends TestCase
{
    use RefreshDatabase;

    private const SPA_ORIGIN = 'http://localhost:5173';

    #[Test]
    #[TestDox('Returns the authenticated user with their role')]
    public function shouldReturnTheAuthenticatedUser(): void
    {
        $user = User::factory()->admin()->create(['username' => 'admin']);
        $this->actingAs($user, 'web');

        $response = $this->getMe();

        $response->assertOk()->assertExactJson(['data' => [
            'id' => $user->id,
            'username' => 'admin',
            'name' => $user->name,
            'email' => $user->email,
            'role' => ['code' => 'admin', 'name' => 'Administrator'],
            'permissions' => ['send_alerts' => true, 'export_orders' => true, 'view_audit_log' => true],
        ]]);
    }

    /** @return array<string, array{RoleCode, array<string, bool>}> */
    public static function permissionsByRole(): array
    {
        return [
            'admin' => [RoleCode::Admin, ['send_alerts' => true, 'export_orders' => true, 'view_audit_log' => true]],
            'pharmacist' => [RoleCode::Pharmacist, ['send_alerts' => true, 'export_orders' => true, 'view_audit_log' => false]],
            'viewer' => [RoleCode::Viewer, ['send_alerts' => false, 'export_orders' => false, 'view_audit_log' => false]],
        ];
    }

    /**
     * @param  array<string, bool>  $expected
     */
    #[Test]
    #[DataProvider('permissionsByRole')]
    #[TestDox('Tells the SPA what a user with the $role role may do, following the role matrix')]
    public function shouldExposeThePermissionsOfEachRole(RoleCode $role, array $expected): void
    {
        $this->actingAs(User::factory()->create(['role_id' => Role::idFor($role)]), 'web');

        $response = $this->getMe();

        $response->assertOk()->assertExactJsonStructure(['data' => ['id', 'username', 'name', 'email', 'role', 'permissions']]);
        $this->assertSame($expected, $response->json('data.permissions'));
    }

    #[Test]
    #[TestDox('Never includes the password in the response')]
    public function shouldNeverReturnThePassword(): void
    {
        $this->actingAs(User::factory()->create(), 'web');

        $response = $this->getMe();

        $response->assertOk()->assertJsonMissingPath('data.password');
    }

    #[Test]
    #[TestDox('Answers 401 when there is no authenticated session')]
    public function shouldRequireAnAuthenticatedSession(): void
    {
        $response = $this->getMe();

        $response->assertUnauthorized();
    }

    private function getMe(): TestResponse
    {
        return $this->withHeader('Referer', self::SPA_ORIGIN)->getJson('/api/v1/auth/me');
    }
}
