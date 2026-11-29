<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_should_report_ok_when_database_is_reachable(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertOk()->assertExactJson(['status' => 'ok']);
    }

    public function test_should_report_unavailable_when_database_connection_fails(): void
    {
        DB::shouldReceive('connection->getPdo')->andThrow(new \PDOException('Connection refused'));

        $response = $this->getJson('/api/v1/health');

        $response->assertServiceUnavailable()->assertExactJson(['status' => 'unavailable']);
    }
}
