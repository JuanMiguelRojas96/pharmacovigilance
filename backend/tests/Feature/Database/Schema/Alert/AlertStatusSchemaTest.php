<?php

namespace Tests\Feature\Database\Schema\Alert;

use App\Enums\Alert\AlertStatusCode;
use App\Models\Alert\AlertStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class AlertStatusSchemaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestDox('Has exactly the status codes declared in the AlertStatusCode enum')]
    public function shouldHaveTheCodesDeclaredInTheEnum(): void
    {
        $expected = array_map(fn (AlertStatusCode $code) => $code->value, AlertStatusCode::cases());

        $actual = AlertStatus::query()->pluck('code')->map(fn (AlertStatusCode $code) => $code->value)->all();

        $this->assertEqualsCanonicalizing($expected, $actual);
    }
}
