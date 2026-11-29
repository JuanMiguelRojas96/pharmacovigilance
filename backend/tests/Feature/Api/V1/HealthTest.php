<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class HealthTest extends TestCase
{
    #[Test]
    #[TestDox('Reports ok when the database is reachable')]
    public function shouldReportOkWhenDatabaseIsReachable(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertOk()->assertExactJson(['status' => 'ok']);
    }

    #[Test]
    #[TestDox('Reports 503 unavailable when the database connection fails')]
    public function shouldReportUnavailableWhenDatabaseConnectionFails(): void
    {
        DB::shouldReceive('connection->getPdo')->andThrow(new \PDOException('Connection refused'));

        $response = $this->getJson('/api/v1/health');

        $response->assertServiceUnavailable()->assertExactJson(['status' => 'unavailable']);
    }
}
