<?php

namespace App\Enums\AuditLog;

/**
 * User actions recorded in audit_logs.action, in "entity.verb" form.
 * New actions are added by the feature that starts recording them.
 */
enum AuditAction: string
{
    case AuthLogin = 'auth.login';
    case AuthLogout = 'auth.logout';
    case AlertSent = 'alert.sent';
}
