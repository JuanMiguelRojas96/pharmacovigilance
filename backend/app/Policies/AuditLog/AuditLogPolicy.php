<?php

namespace App\Policies\AuditLog;

use App\Enums\User\RoleCode;
use App\Models\User\User;

/**
 * Who may read the audit trail. Discovered automatically for
 * App\Models\AuditLog\AuditLog.
 */
class AuditLogPolicy
{
    /**
     * The trail shows what every employee did: supervision information,
     * so only administrators.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(RoleCode::Admin);
    }
}
