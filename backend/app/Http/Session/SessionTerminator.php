<?php

namespace App\Http\Session;

use Illuminate\Http\Request;

/**
 * Destroys the HTTP side of a session that has just been logged out: the
 * session data and its id, plus the CSRF token, so none of them can be
 * reused. Shared by the voluntary logout and the expulsion of a disabled user.
 */
final class SessionTerminator
{
    public function terminate(Request $request): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
