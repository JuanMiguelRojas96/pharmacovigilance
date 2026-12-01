<?php

namespace App\Exceptions\Auth;

use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * A rejected login attempt. The service throws it without knowing about HTTP;
 * Laravel calls render() to turn it into a 422 response with the same shape
 * as a validation error, so the SPA shows it under the username field.
 */
abstract class AbstractLoginException extends Exception
{
    public function render(): JsonResponse
    {
        return new JsonResponse([
            'message' => $this->getMessage(),
            'errors' => ['username' => [$this->getMessage()]],
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
