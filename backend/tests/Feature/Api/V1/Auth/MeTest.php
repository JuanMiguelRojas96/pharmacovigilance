<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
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
        ]]);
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
