<?php

namespace App\Http\RateLimiters;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;

/**
 * A named rate limiter. Routes apply it with the "throttle:{name}" middleware;
 * RateLimitServiceProvider registers every implementation it lists.
 */
interface RateLimiterInterface
{
    public function name(): string;

    public function limit(Request $request): Limit;
}
