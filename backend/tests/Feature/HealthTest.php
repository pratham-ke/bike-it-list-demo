<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_returns_ok_status(): void
    {
        $this->setRoutingProvider('none', [
            'secret_token' => '',
            'valhalla_base_url' => '',
        ]);

        $response = $this->getJson('/api/health');

        $response
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'service' => 'bike-it-list-api',
                'routing_provider' => 'none',
                'mapbox_secret_configured' => false,
                'valhalla_url_configured' => false,
            ]);

        $payload = $response->json();
        $this->assertArrayNotHasKey('MAPBOX_SECRET_TOKEN', $payload);
        $this->assertArrayNotHasKey('access_token', $payload);
        $this->assertArrayNotHasKey('secret_token', $payload);
        $this->assertArrayNotHasKey('valhalla_base_url', $payload);
    }

    public function test_health_reports_configuration_flags_without_secret_values(): void
    {
        $this->setRoutingProvider('mapbox', [
            'secret_token' => 'test-secret-token-do-not-leak',
            'valhalla_base_url' => 'http://valhalla.test:8002',
        ]);

        $response = $this->getJson('/api/health');

        $response
            ->assertOk()
            ->assertJson([
                'routing_provider' => 'mapbox',
                'mapbox_secret_configured' => true,
                'valhalla_url_configured' => true,
            ]);

        $content = $response->getContent();
        $this->assertStringNotContainsString('test-secret-token-do-not-leak', $content);
        $this->assertStringNotContainsString('valhalla.test', $content);
    }
}
