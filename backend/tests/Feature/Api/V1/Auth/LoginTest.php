<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const SPA_ORIGIN = 'http://localhost:5173';

    #[Test]
    #[TestDox('Returns the user with their role and starts an authenticated session')]
    public function shouldReturnTheUserAndAuthenticate(): void
    {
        $user = User::factory()->viewer()->create(['username' => 'viewer', 'password' => 'secret-pass']);

        $response = $this->postLogin(['username' => 'viewer', 'password' => 'secret-pass']);

        $response->assertOk()->assertExactJson(['data' => [
            'id' => $user->id,
            'username' => 'viewer',
            'name' => $user->name,
            'email' => $user->email,
            'role' => ['code' => 'viewer', 'name' => 'Viewer'],
            'permissions' => ['send_alerts' => false, 'export_orders' => false, 'view_audit_log' => false],
        ]]);
        $this->assertAuthenticatedAs($user, 'web');
    }

    #[Test]
    #[TestDox('Never includes the password in the response')]
    public function shouldNeverReturnThePassword(): void
    {
        User::factory()->create(['username' => 'viewer', 'password' => 'secret-pass']);

        $response = $this->postLogin(['username' => 'viewer', 'password' => 'secret-pass']);

        $response->assertOk()->assertJsonMissingPath('data.password');
    }

    #[Test]
    #[TestDox('Answers 422 with a generic message under username for a wrong password')]
    public function shouldRejectAWrongPasswordWithAGenericMessage(): void
    {
        User::factory()->create(['username' => 'viewer', 'password' => 'secret-pass']);

        $response = $this->postLogin(['username' => 'viewer', 'password' => 'wrong-pass']);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.username.0', 'These credentials do not match our records.');
        $this->assertGuest('web');
    }

    #[Test]
    #[TestDox('Answers an unknown username exactly like a wrong password')]
    public function shouldAnswerAnUnknownUsernameLikeAWrongPassword(): void
    {
        User::factory()->create(['username' => 'viewer', 'password' => 'secret-pass']);

        $unknownUser = $this->postLogin(['username' => 'nobody', 'password' => 'secret-pass']);
        $wrongPassword = $this->postLogin(['username' => 'viewer', 'password' => 'wrong-pass']);

        $this->assertSame($wrongPassword->status(), $unknownUser->status());
        $this->assertSame($wrongPassword->json(), $unknownUser->json());
    }

    #[Test]
    #[TestDox('Answers 422 saying the account is disabled for a deactivated user')]
    public function shouldRejectADeactivatedUser(): void
    {
        User::factory()->inactive()->create(['username' => 'former', 'password' => 'secret-pass']);

        $response = $this->postLogin(['username' => 'former', 'password' => 'secret-pass']);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.username.0', 'This account is disabled. Contact an administrator.');
        $this->assertGuest('web');
    }

    #[Test]
    #[TestDox('Requires username and password')]
    public function shouldRequireUsernameAndPassword(): void
    {
        $response = $this->postLogin([]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['username', 'password']);
    }

    #[Test]
    #[TestDox('Rejects a username longer than 50 characters')]
    public function shouldRejectAnOverlongUsername(): void
    {
        $response = $this->postLogin(['username' => str_repeat('a', 51), 'password' => 'secret-pass']);

        $response->assertUnprocessable()->assertJsonValidationErrors(['username']);
    }

    #[Test]
    #[TestDox('Blocks the 6th attempt within a minute with 429 Too Many Requests')]
    public function shouldThrottleAfterFiveAttempts(): void
    {
        User::factory()->create(['username' => 'viewer', 'password' => 'secret-pass']);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postLogin(['username' => 'viewer', 'password' => 'wrong-pass'])->assertUnprocessable();
        }
        $sixthAttempt = $this->postLogin(['username' => 'viewer', 'password' => 'secret-pass']);

        $sixthAttempt->assertTooManyRequests();
        $this->assertGuest('web');
    }

    /**
     * @param  array<string, string>  $credentials
     */
    private function postLogin(array $credentials): TestResponse
    {
        return $this->withHeader('Referer', self::SPA_ORIGIN)->postJson('/api/v1/auth/login', $credentials);
    }
}
