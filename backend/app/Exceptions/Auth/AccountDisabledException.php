<?php

namespace App\Exceptions\Auth;

/**
 * Correct credentials for a deactivated user. Saying so leaks nothing:
 * only someone who knows the password reaches this error.
 */
class AccountDisabledException extends AbstractLoginException
{
    public function __construct()
    {
        parent::__construct('This account is disabled. Contact an administrator.');
    }
}
