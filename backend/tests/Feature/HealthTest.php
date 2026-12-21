<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_reports_api_and_database(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertOk()->assertJsonPath('status', 'ok');
        $this->assertStringStartsWith('SQLite ', $response->json('database'));
    }

    public function test_unknown_api_route_returns_json_404(): void
    {
        $this->getJson('/api/missing')->assertNotFound()->assertJsonStructure(['message']);
    }
}
