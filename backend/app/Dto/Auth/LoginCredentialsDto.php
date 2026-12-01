<?php

namespace App\Dto\Auth;

/**
 * What a login attempt carries: the credentials and where it came from.
 */
final readonly class LoginCredentialsDto
{
    public function __construct(
        public string $username,
        #[\SensitiveParameter] public string $password,
        public ?string $ipAddress = null,
    ) {}
}
