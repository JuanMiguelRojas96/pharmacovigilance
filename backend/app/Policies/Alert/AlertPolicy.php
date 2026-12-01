<?php

namespace App\Policies\Alert;

use App\Enums\User\RoleCode;
use App\Models\User\User;

/**
 * Who may act on recall alerts. Discovered automatically for
 * App\Models\Alert\Alert (Models -> Policies in the namespace).
 */
class AlertPolicy
{
    /**
     * Sending an alert (one customer or in bulk) has real-world impact: a
     * health warning reaches a patient. Only the people running the recall.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(RoleCode::Admin, RoleCode::Pharmacist);
    }
}
