<?php

namespace App\Providers\Http;

use App\Http\RateLimiters\Auth\LoginRateLimiter;
use App\Http\RateLimiters\RateLimiterInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Registers the named rate limiters. Each rule lives in its own class;
 * adding a limiter means adding it to RATE_LIMITERS, not editing this logic.
 */
class RateLimitServiceProvider extends ServiceProvider
{
    /** @var list<class-string<RateLimiterInterface>> */
    private const RATE_LIMITERS = [
        LoginRateLimiter::class,
    ];

    public function boot(): void
    {
        foreach (self::RATE_LIMITERS as $class) {
            $this->registerRateLimiter($this->app->make($class));
        }
    }

    private function registerRateLimiter(RateLimiterInterface $limiter): void
    {
        RateLimiter::for($limiter->name(), fn (Request $request) => $limiter->limit($request));
    }
}
