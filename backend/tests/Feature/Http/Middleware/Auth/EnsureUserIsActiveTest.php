<?php

namespace Tests\Feature\Http\Middleware\Auth;

use App\Enums\AuditLog\AuditAction;
use App\Models\AuditLog\AuditLog;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * Exercised through a protected route (/api/v1/auth/me) so the whole
 * middleware chain runs: session, auth:sanctum, then this middleware.
 */
class EnsureUserIsActiveTest extends TestCase
{
    use RefreshDatabase;

    private const SPA_ORIGIN = 'http://localhost:5173';

    #[Test]
    #[TestDox('Lets an active user through to the protected route')]
    public function shouldLetAnActiveUserThrough(): void
    {
        $this->actingAs(User::factory()->create(), 'web');

        $response = $this->getProtectedRoute();

        $response->assertOk();
    }

    #[Test]
    #[TestDox('Answers 401 with a disabled-account message to a user deactivated mid-session')]
    public function shouldRejectAUserDeactivatedMidSession(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web');
        $user->update(['is_active' => false]);

        $response = $this->getProtectedRoute();

        $response->assertUnauthorized()
            ->assertExactJson(['message' => 'This account is disabled. Contact an administrator.']);
    }

    #[Test]
    #[TestDox('Ends the session of the deactivated user')]
    public function shouldEndTheSessionOfTheDeactivatedUser(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web');
        $user->update(['is_active' => false]);

        $this->getProtectedRoute();

        $this->assertGuest('web');
    }

    #[Test]
    #[TestDox('Records the expulsion as a logout with reason account_disabled in the audit trail')]
    public function shouldAuditTheExpulsionWithItsReason(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web');
        $user->update(['is_active' => false]);

        $this->getProtectedRoute();

        $log = AuditLog::query()->where('user_id', $user->id)->sole();
        $this->assertSame(AuditAction::AuthLogout, $log->action);
        $this->assertSame(['reason' => 'account_disabled'], $log->metadata);
    }

    private function getProtectedRoute(): TestResponse
    {
        return $this->withHeader('Referer', self::SPA_ORIGIN)->getJson('/api/v1/auth/me');
    }
}
