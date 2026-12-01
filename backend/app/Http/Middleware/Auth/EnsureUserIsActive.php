<?php

namespace App\Http\Middleware\Auth;

use App\Enums\Auth\LogoutReason;
use App\Exceptions\Auth\SessionEndedException;
use App\Http\Session\SessionTerminator;
use App\Models\User\User;
use App\Services\Auth\AuthenticationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the session of a user deactivated while logged in. Runs after
 * auth:sanctum, which only checks that someone is logged in, not that the
 * account is still active. It only decides: logging out, destroying the
 * session and rendering the response are delegated.
 */
class EnsureUserIsActive
{
    public function __construct(
        private readonly AuthenticationService $authenticationService,
        private readonly SessionTerminator $sessionTerminator,
    ) {}

    /**
     * @throws SessionEndedException when the authenticated user is disabled
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null || $user->is_active) {
            return $next($request);
        }

        $this->authenticationService->logout($user, $request->ip(), LogoutReason::AccountDisabled);
        $this->sessionTerminator->terminate($request);

        throw new SessionEndedException('This account is disabled. Contact an administrator.');
    }
}
