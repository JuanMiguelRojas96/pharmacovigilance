<?php

namespace App\Http\RateLimiters\Auth;

use App\Http\RateLimiters\RateLimiterInterface;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Slows down brute force on the login endpoint. The key combines username and
 * IP: per IP only would lock out colleagues behind the same network, per
 * username only would let anyone lock out someone else's account.
 */
class LoginRateLimiter implements RateLimiterInterface
{
    private const MAX_ATTEMPTS_PER_MINUTE = 5;

    public function name(): string
    {
        return 'login';
    }

    public function limit(Request $request): Limit
    {
        return Limit::perMinute(self::MAX_ATTEMPTS_PER_MINUTE)->by($this->key($request));
    }

    private function key(Request $request): string
    {
        return Str::lower((string) $request->input('username')).'|'.$request->ip();
    }
}
