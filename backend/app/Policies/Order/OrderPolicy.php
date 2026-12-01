<?php

namespace App\Policies\Order;

use App\Enums\User\RoleCode;
use App\Models\User\User;

/**
 * Who may act on orders beyond reading them (reading only requires being
 * authenticated). Discovered automatically for App\Models\Order\Order.
 */
class OrderPolicy
{
    /**
     * A CSV export takes personal data of many customers out of the system,
     * so it is limited to the people running the recall.
     */
    public function export(User $user): bool
    {
        return $user->hasRole(RoleCode::Admin, RoleCode::Pharmacist);
    }
}
