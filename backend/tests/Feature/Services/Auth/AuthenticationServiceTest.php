<?php

namespace Tests\Feature\Services\Auth;

use App\Dto\Auth\LoginCredentialsDto;
use App\Enums\AuditLog\AuditAction;
use App\Enums\Auth\LogoutReason;
use App\Exceptions\Auth\AccountDisabledException;
use App\Exceptions\Auth\InvalidCredentialsException;
use App\Models\AuditLog\AuditLog;
use App\Models\User\User;
use App\Services\Auth\AuthenticationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class AuthenticationServiceTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestDox('Logs in an active user with valid credentials and starts the session')]
    public function shouldLogInAnActiveUserWithValidCredentials(): void
    {
        $user = User::factory()->create(['username' => 'pharmacist', 'password' => 'secret-pass']);

        $loggedIn = $this->service()->login(new LoginCredentialsDto('pharmacist', 'secret-pass', '10.0.0.1'));

        $this->assertTrue($loggedIn->is($user));
        $this->assertAuthenticatedAs($user, 'web');
    }

    #[Test]
    #[TestDox('Records a successful login in the audit trail with the IP address')]
    public function shouldRecordTheLoginInTheAuditTrail(): void
    {
        $user = User::factory()->create(['username' => 'pharmacist', 'password' => 'secret-pass']);

        $this->service()->login(new LoginCredentialsDto('pharmacist', 'secret-pass', '10.0.0.1'));

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login',
            'ip_address' => '10.0.0.1',
        ]);
    }

    #[Test]
    #[TestDox('Rejects a wrong password without starting a session')]
    public function shouldRejectAWrongPassword(): void
    {
        User::factory()->create(['username' => 'pharmacist', 'password' => 'secret-pass']);

        $this->expectException(InvalidCredentialsException::class);

        try {
            $this->service()->login(new LoginCredentialsDto('pharmacist', 'wrong-pass'));
        } finally {
            $this->assertGuest('web');
        }
    }

    #[Test]
    #[TestDox('Rejects an unknown username with the same error as a wrong password')]
    public function shouldRejectAnUnknownUsernameWithTheSameError(): void
    {
        $this->expectException(InvalidCredentialsException::class);

        $this->service()->login(new LoginCredentialsDto('nobody', 'secret-pass'));
    }

    #[Test]
    #[TestDox('Rejects a deactivated user even with valid credentials, without auditing a login')]
    public function shouldRejectADeactivatedUser(): void
    {
        User::factory()->inactive()->create(['username' => 'former', 'password' => 'secret-pass']);

        $this->expectException(AccountDisabledException::class);

        try {
            $this->service()->login(new LoginCredentialsDto('former', 'secret-pass'));
        } finally {
            $this->assertGuest('web');
            $this->assertDatabaseCount('audit_logs', 0);
        }
    }

    #[Test]
    #[TestDox('Logs a rejected attempt with the username and IP, never the password')]
    public function shouldLogRejectedAttemptsWithoutThePassword(): void
    {
        Log::spy();

        try {
            $this->service()->login(new LoginCredentialsDto('nobody', 'secret-pass', '10.0.0.1'));
        } catch (InvalidCredentialsException) {
        }

        Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $message, array $context) => $message === 'Login rejected: invalid credentials'
                && $context === ['username' => 'nobody', 'ip' => '10.0.0.1'],
        );
    }

    #[Test]
    #[TestDox('Logs out the authenticated user, ending the session')]
    public function shouldLogOutTheAuthenticatedUser(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        $this->service()->logout($user, '10.0.0.1');

        $this->assertGuest('web');
    }

    #[Test]
    #[TestDox('Records the logout in the audit trail with the IP address, as requested by the user by default')]
    public function shouldRecordTheLogoutInTheAuditTrail(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        $this->service()->logout($user, '10.0.0.1');

        $log = AuditLog::query()->where('user_id', $user->id)->sole();
        $this->assertSame(AuditAction::AuthLogout, $log->action);
        $this->assertSame('10.0.0.1', $log->ip_address);
        $this->assertSame(['reason' => 'user_requested'], $log->metadata);
    }

    #[Test]
    #[TestDox('Records the given reason when the system ends the session')]
    public function shouldRecordTheGivenLogoutReason(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        $this->service()->logout($user, reason: LogoutReason::AccountDisabled);

        $log = AuditLog::query()->where('user_id', $user->id)->sole();
        $this->assertSame(['reason' => 'account_disabled'], $log->metadata);
    }

    private function service(): AuthenticationService
    {
        return $this->app->make(AuthenticationService::class);
    }
}
