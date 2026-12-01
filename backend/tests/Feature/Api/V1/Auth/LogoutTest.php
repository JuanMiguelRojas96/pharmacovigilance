<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Enums\AuditLog\AuditAction;
use App\Models\AuditLog\AuditLog;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    private const SPA_ORIGIN = 'http://localhost:5173';

    #[Test]
    #[TestDox('Ends the session and answers 204 No Content')]
    public function shouldEndTheSessionWithNoContent(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        $response = $this->postLogout();

        $response->assertNoContent();
        $this->assertGuest('web');
    }

    #[Test]
    #[TestDox('Records the logout in the audit trail as requested by the user')]
    public function shouldRecordTheLogout(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        $this->postLogout();

        $log = AuditLog::query()->where('user_id', $user->id)->sole();
        $this->assertSame(AuditAction::AuthLogout, $log->action);
        $this->assertSame(['reason' => 'user_requested'], $log->metadata);
    }

    #[Test]
    #[TestDox('Answers 401 when there is no authenticated session')]
    public function shouldRequireAnAuthenticatedSession(): void
    {
        $response = $this->postLogout();

        $response->assertUnauthorized();
        $this->assertDatabaseCount('audit_logs', 0);
    }

    private function postLogout(): TestResponse
    {
        return $this->withHeader('Referer', self::SPA_ORIGIN)->postJson('/api/v1/auth/logout');
    }
}
