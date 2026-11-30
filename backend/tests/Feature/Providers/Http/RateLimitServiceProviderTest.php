<?php

namespace Tests\Feature\Providers\Http;

use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class RateLimitServiceProviderTest extends TestCase
{
    #[Test]
    #[TestDox('Registers the login rate limiter when the application boots')]
    public function shouldRegisterTheLoginRateLimiter(): void
    {
        $limiter = RateLimiter::limiter('login');

        $this->assertNotNull($limiter);
    }
}
