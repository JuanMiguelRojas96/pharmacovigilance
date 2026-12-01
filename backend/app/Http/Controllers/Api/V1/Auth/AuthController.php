<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\User\UserResource;
use App\Services\Auth\AuthenticationService;

/**
 * HTTP side of authentication: requests in, session handling, responses out.
 * The business rules live in AuthenticationService.
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly AuthenticationService $authenticationService,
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
}
