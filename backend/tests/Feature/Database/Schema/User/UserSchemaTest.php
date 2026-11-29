<?php

namespace Tests\Feature\Database\Schema\User;

use App\Models\User\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class UserSchemaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestDox('Rejects two users with the same username')]
    public function shouldRejectADuplicatedUsername(): void
    {
        User::factory()->create(['username' => 'pharmacist']);

        $this->expectException(QueryException::class);

        User::factory()->create(['username' => 'pharmacist']);
    }
}
