<?php

namespace App\Providers\Service;

use App\Services\AuditLog\AuditLoggerInterface;
use App\Services\AuditLog\AuditLogService;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the audit trail contract to its implementation: whoever asks the
 * container for AuditLoggerInterface receives an AuditLogService.
 */
class AuditServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        AuditLoggerInterface::class => AuditLogService::class,
    ];
}
