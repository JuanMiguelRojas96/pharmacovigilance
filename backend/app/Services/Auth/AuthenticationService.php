<?php

namespace App\Services\Auth;

use App\Dto\AuditLog\AuditEntryDto;
use App\Dto\Auth\LoginCredentialsDto;
use App\Enums\AuditLog\AuditAction;
use App\Enums\Auth\LogoutReason;
use App\Exceptions\Auth\AccountDisabledException;
use App\Exceptions\Auth\InvalidCredentialsException;
use App\Models\User\User;
use App\Services\AuditLog\AuditLoggerInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Logs users in and out: checks the credentials and the account state,
 * starts or ends the authenticated session and records it in the audit
 * trail. HTTP concerns (request, session storage, response) stay in the
 * controller.
 */
class AuthenticationService
{
    public function __construct(
        private readonly AuditLoggerInterface $auditLogger,
    ) {}

    /**
     * @throws InvalidCredentialsException when the username or password is wrong
     * @throws AccountDisabledException when the credentials are right but the user is inactive
     */
    public function login(LoginCredentialsDto $credentials): User
    {
        $user = $this->findUserWithValidPassword($credentials);

        if ($user === null) {
            $this->logRejectedAttempt('invalid credentials', $credentials);

            throw new InvalidCredentialsException;
        }

        if (! $user->is_active) {
            $this->logRejectedAttempt('account disabled', $credentials);

            throw new AccountDisabledException;
        }

        Auth::guard('web')->login($user);
        $this->auditLogger->record(new AuditEntryDto($user, AuditAction::AuthLogin, ipAddress: $credentials->ipAddress));

        return $user;
    }

    /**
     * Ends the user's authenticated session and records it in the audit trail
     * with the reason. Destroying the HTTP session data is left to the caller.
     */
    public function logout(
        User $user,
        ?string $ipAddress = null,
        LogoutReason $reason = LogoutReason::UserRequested,
    ): void {
        Auth::guard('web')->logout();
        $this->auditLogger->record(new AuditEntryDto(
            $user,
            AuditAction::AuthLogout,
            metadata: ['reason' => $reason->value],
            ipAddress: $ipAddress,
        ));
    }

    private function findUserWithValidPassword(LoginCredentialsDto $credentials): ?User
    {
        $user = User::query()->where('username', $credentials->username)->first();

        if ($user === null) {
            // Burn the same hashing work a real check costs, with the current
            // hasher settings, so timing does not reveal that the username is unknown.
            Hash::make($credentials->password);

            return null;
        }

        return Hash::check($credentials->password, $user->password) ? $user : null;
    }

    /**
     * Failed logins go to the application log (not the audit trail, which only
     * holds actions of real users). The password is never logged.
     */
    private function logRejectedAttempt(string $reason, LoginCredentialsDto $credentials): void
    {
        Log::warning("Login rejected: {$reason}", [
            'username' => $credentials->username,
            'ip' => $credentials->ipAddress,
        ]);
    }
}
