<?php

namespace App\Exceptions\Auth;

use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The system ended an authenticated session (e.g. the account was disabled).
 * Rendered as 401: the client is no longer authenticated and must log in again.
 */
class SessionEndedException extends Exception
{
    public function render(): JsonResponse
    {
        return new JsonResponse(['message' => $this->getMessage()], Response::HTTP_UNAUTHORIZED);
    }
}
