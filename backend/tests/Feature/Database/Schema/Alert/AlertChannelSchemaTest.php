<?php

namespace Tests\Feature\Database\Schema\Alert;

use App\Enums\Alert\AlertChannelCode;
use App\Models\Alert\AlertChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class AlertChannelSchemaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestDox('Has exactly the channel codes declared in the AlertChannelCode enum')]
    public function shouldHaveTheCodesDeclaredInTheEnum(): void
    {
        $expected = array_map(fn (AlertChannelCode $code) => $code->value, AlertChannelCode::cases());

        $actual = AlertChannel::query()->pluck('code')->map(fn (AlertChannelCode $code) => $code->value)->all();

        $this->assertEqualsCanonicalizing($expected, $actual);
    }
}
