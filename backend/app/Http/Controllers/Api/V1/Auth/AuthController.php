<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\User\UserResource;
use App\Http\Session\SessionTerminator;
use App\Services\Auth\AuthenticationService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * HTTP side of authentication: requests in, session handling, responses out.
 * The business rules live in AuthenticationService.
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly AuthenticationService $authenticationService,
        private readonly SessionTerminator $sessionTerminator,
    ) {}

    public function login(LoginRequest $request): UserResource
    {
        $user = $this->authenticationService->login($request->toDto());

        // New session id after login, so a session id planted before
        // authenticating (session fixation) becomes useless.
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return new UserResource($user->load('role'));
    }

    public function logout(Request $request): Response
    {
        $this->authenticationService->logout($request->user(), $request->ip());
        $this->sessionTerminator->terminate($request);

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('role'));
    }
}
