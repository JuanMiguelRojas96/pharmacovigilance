<?php

namespace App\Services\AuditLog;

use App\Dto\AuditLog\AuditEntryDto;
use App\Models\AuditLog\AuditLog;

/**
 * Records what a user did, for the audit trail. Callers depend on this
 * contract, not on where the trail is stored.
 */
interface AuditLoggerInterface
{
    public function record(AuditEntryDto $entry): AuditLog;
}
