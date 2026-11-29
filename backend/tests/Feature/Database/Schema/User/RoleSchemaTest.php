<?php

namespace Tests\Feature\Database\Schema\User;

use App\Enums\User\RoleCode;
use App\Models\User\Role;
use App\Models\User\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class RoleSchemaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestDox('Has exactly the role codes declared in the RoleCode enum')]
    public function shouldHaveTheCodesDeclaredInTheEnum(): void
    {
        $expected = array_map(fn (RoleCode $code) => $code->value, RoleCode::cases());

        $actual = Role::query()->pluck('code')->map(fn (RoleCode $code) => $code->value)->all();

        $this->assertEqualsCanonicalizing($expected, $actual);
    }

    #[Test]
    #[TestDox('Prevents deleting a role assigned to users (restrict)')]
    public function shouldPreventDeletingARoleAssignedToUsers(): void
    {
        $user = User::factory()->viewer()->create();

        $this->expectException(QueryException::class);

        $user->role->delete();
    }
}
