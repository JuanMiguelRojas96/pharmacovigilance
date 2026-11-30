<?php

namespace App\Services\AuditLog;

use App\Dto\AuditLog\AuditEntryDto;
use App\Models\AuditLog\AuditLog;

/**
 * Application service that records the audit trail in the audit_logs table.
 */
class AuditLogService implements AuditLoggerInterface
{
    public function record(AuditEntryDto $entry): AuditLog
    {
        return AuditLog::query()->create([
            'user_id' => $entry->user->id,
            'action' => $entry->action,
            'auditable_type' => $entry->auditable?->getMorphClass(),
            'auditable_id' => $entry->auditable?->getKey(),
            'metadata' => $entry->metadata === [] ? null : $entry->metadata,
            'ip_address' => $entry->ipAddress,
        ]);
    }
}
