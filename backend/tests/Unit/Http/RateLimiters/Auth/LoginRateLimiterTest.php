<?php

namespace Tests\Unit\Http\RateLimiters\Auth;

use App\Http\RateLimiters\Auth\LoginRateLimiter;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class LoginRateLimiterTest extends TestCase
{
    #[Test]
    #[TestDox('Is registered under the name "login" used by the throttle middleware')]
    public function shouldBeNamedLogin(): void
    {
        $limiter = new LoginRateLimiter;

        $this->assertSame('login', $limiter->name());
    }

    #[Test]
    #[TestDox('Allows 5 attempts per minute')]
    public function shouldAllowFiveAttemptsPerMinute(): void
    {
        $request = $this->loginRequest('pharmacist', '10.0.0.1');

        $limit = (new LoginRateLimiter)->limit($request);

        $this->assertSame(5, $limit->maxAttempts);
        $this->assertSame(60, $limit->decaySeconds);
    }

    #[Test]
    #[TestDox('Keys attempts by username and IP, ignoring username case')]
    public function shouldKeyAttemptsByLowercasedUsernameAndIp(): void
    {
        $request = $this->loginRequest('PharMacist', '10.0.0.1');

        $limit = (new LoginRateLimiter)->limit($request);

        $this->assertSame('pharmacist|10.0.0.1', $limit->key);
    }

    #[Test]
    #[TestDox('Counts attempts separately for the same username from different IPs')]
    public function shouldSeparateTheSameUsernameFromDifferentIps(): void
    {
        $limiter = new LoginRateLimiter;

        $fromOffice = $limiter->limit($this->loginRequest('pharmacist', '10.0.0.1'));
        $fromElsewhere = $limiter->limit($this->loginRequest('pharmacist', '203.0.113.7'));

        $this->assertNotSame($fromOffice->key, $fromElsewhere->key);
    }

    private function loginRequest(string $username, string $ip): Request
    {
        return Request::create('/api/v1/auth/login', 'POST', ['username' => $username], server: ['REMOTE_ADDR' => $ip]);
    }
}
