<?php

namespace App\Enums\Auth;

/**
 * Why an authenticated session ended. Stored in the auth.logout audit
 * entry metadata, so the trail tells a voluntary logout from an expulsion.
 */
enum LogoutReason: string
{
    case UserRequested = 'user_requested';
    case AccountDisabled = 'account_disabled';
}
