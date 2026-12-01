<?php

namespace App\Exceptions\Auth;

/**
 * Unknown username or wrong password. Both cases share one message on
 * purpose: telling them apart would reveal which usernames exist.
 */
class InvalidCredentialsException extends AbstractLoginException
{
    public function __construct()
    {
        parent::__construct('These credentials do not match our records.');
    }
}
