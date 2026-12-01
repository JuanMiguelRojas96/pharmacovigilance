<?php

namespace Tests\Feature\Database\Schema\AuditLog;

use App\Enums\AuditLog\AuditAction;
use App\Models\AuditLog\AuditLog;
use App\Models\User\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class AuditLogSchemaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestDox('Prevents deleting a user who has audit entries (restrict)')]
    public function shouldPreventDeletingAUserWithAuditEntries(): void
    {
        $user = User::factory()->create();
        AuditLog::query()->create(['user_id' => $user->id, 'action' => AuditAction::AuthLogin]);

        $this->expectException(QueryException::class);

        $user->delete();
    }

    #[Test]
    #[TestDox('Stores the polymorphic target as a morph map alias, not a class name')]
    public function shouldStoreTheAuditableTypeAsAMorphAlias(): void
    {
        $user = User::factory()->create();

        $log = AuditLog::query()->create([
            'user_id' => $user->id,
            'action' => AuditAction::AuthLogin,
            'auditable_type' => $user->getMorphClass(),
            'auditable_id' => $user->id,
        ]);

        $this->assertSame('user', $log->fresh()->auditable_type);
        $this->assertTrue($log->auditable->is($user));
    }
}
