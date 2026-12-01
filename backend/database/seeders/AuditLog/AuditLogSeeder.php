<?php

namespace Database\Seeders\AuditLog;

use App\Enums\AuditLog\AuditAction;
use App\Models\Alert\Alert;
use App\Models\AuditLog\AuditLog;
use Illuminate\Database\Seeder;

/**
 * Audit trail consistent with the seeded alerts: one "alert.sent" entry per
 * alert, by the user who triggered it, at the time it was triggered.
 */
class AuditLogSeeder extends Seeder
{
    public function run(): void
    {
        Alert::query()->with(['medication', 'channel'])->each(function (Alert $alert): void {
            AuditLog::query()->forceCreate([
                'user_id' => $alert->user_id,
                'action' => AuditAction::AlertSent,
                'auditable_type' => $alert->getMorphClass(),
                'auditable_id' => $alert->id,
                'metadata' => [
                    'lot' => $alert->medication->lot_number,
                    'channel' => $alert->channel->code->value,
                ],
                'ip_address' => '127.0.0.1',
                'created_at' => $alert->created_at,
            ]);
        });
    }
}
