<?php

namespace Tests\Feature\Services\AuditLog;

use App\Dto\AuditLog\AuditEntryDto;
use App\Enums\AuditLog\AuditAction;
use App\Models\Alert\Alert;
use App\Models\User\User;
use App\Services\AuditLog\AuditLoggerInterface;
use App\Services\AuditLog\AuditLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class AuditLogServiceTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestDox('Is the implementation the container provides for AuditLoggerInterface')]
    public function shouldBeBoundToTheAuditLoggerContract(): void
    {
        $logger = $this->app->make(AuditLoggerInterface::class);

        $this->assertInstanceOf(AuditLogService::class, $logger);
    }

    #[Test]
    #[TestDox('Records the action, the user who did it and their IP address')]
    public function shouldRecordTheActionUserAndIpAddress(): void
    {
        $user = User::factory()->create();

        $log = $this->logger()->record(new AuditEntryDto($user, AuditAction::AuthLogin, ipAddress: '10.0.0.1'));

        $this->assertDatabaseHas('audit_logs', [
            'id' => $log->id,
            'user_id' => $user->id,
            'action' => 'auth.login',
            'ip_address' => '10.0.0.1',
            'auditable_type' => null,
            'metadata' => null,
        ]);
    }

    #[Test]
    #[TestDox('Stores the target entity as its morph map alias and id')]
    public function shouldStoreTheTargetAsMorphAliasAndId(): void
    {
        $alert = Alert::factory()->create();

        $log = $this->logger()->record(new AuditEntryDto($alert->user, AuditAction::AlertSent, $alert));

        $this->assertSame('alert', $log->fresh()->auditable_type);
        $this->assertSame($alert->id, $log->fresh()->auditable_id);
    }

    #[Test]
    #[TestDox('Stores the action context as metadata')]
    public function shouldStoreTheContextAsMetadata(): void
    {
        $user = User::factory()->create();

        $log = $this->logger()->record(new AuditEntryDto($user, AuditAction::AlertSent, metadata: ['lot' => '951357', 'channel' => 'email']));

        $this->assertSame(['lot' => '951357', 'channel' => 'email'], $log->fresh()->metadata);
    }

    private function logger(): AuditLoggerInterface
    {
        return $this->app->make(AuditLoggerInterface::class);
    }
}
