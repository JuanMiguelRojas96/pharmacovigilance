<?php

namespace App\Http\Requests\Auth;

use App\Dto\Auth\LoginCredentialsDto;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the shape of a login request (not the credentials themselves:
 * that is AuthenticationService's job) and turns it into the service DTO.
 */
class LoginRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function toDto(): LoginCredentialsDto
    {
        return new LoginCredentialsDto(
            username: $this->validated('username'),
            password: $this->validated('password'),
            ipAddress: $this->ip(),
        );
    }
}
