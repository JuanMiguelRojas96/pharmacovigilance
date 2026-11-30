<?php

namespace App\Dto\AuditLog;

use App\Enums\AuditLog\AuditAction;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;

/**
 * One entry of the audit trail: who did what, on which entity, with which
 * context and from where. Immutable data, independent of how it is stored.
 */
final readonly class AuditEntryDto
{
    /**
     * @param  Model|null  $auditable  the entity the action was about, if any
     * @param  array<string, mixed>  $metadata  context that varies per action
     */
    public function __construct(
        public User $user,
        public AuditAction $action,
        public ?Model $auditable = null,
        public array $metadata = [],
        public ?string $ipAddress = null,
    ) {}
}
