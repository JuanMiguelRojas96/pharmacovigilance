<?php

namespace App\Http\Resources\User;

use App\Models\Alert\Alert;
use App\Models\AuditLog\AuditLog;
use App\Models\Order\Order;
use App\Models\User\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The authenticated user as the SPA sees it, with what they are allowed
 * to do. Never exposes credentials.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'name' => $this->name,
            'email' => $this->email,
            'role' => [
                'code' => $this->role->code->value,
                'name' => $this->role->name,
            ],
            'permissions' => $this->permissions(),
        ];
    }

    /**
     * What the user may do, resolved through the same policies the API
     * enforces, so the SPA can hide actions without duplicating the rules.
     *
     * @return array<string, bool>
     */
    private function permissions(): array
    {
        return [
            'send_alerts' => $this->can('create', Alert::class),
            'export_orders' => $this->can('export', Order::class),
            'view_audit_log' => $this->can('viewAny', AuditLog::class),
        ];
    }
}
