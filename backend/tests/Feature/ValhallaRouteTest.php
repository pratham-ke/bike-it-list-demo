<?php

namespace Tests\Feature;

use App\Routing\EncodedPolyline;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ValhallaRouteTest extends TestCase
{
    /**
     * @return array<string, float>
     */
    private function validPayload(): array
    {
        return [
            'origin_longitude' => -0.1278,
            'origin_latitude' => 51.5074,
            'destination_longitude' => -1.2577,
            'destination_latitude' => 51.7520,
        ];
    }

    /**
     * @return list<array{0: float, 1: float}>
     */
    private function sampleCoordinates(): array
    {
        return [
            [-0.1278, 51.5074],
            [-0.5000, 51.6000],
            [-1.2577, 51.7520],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function valhallaSuccessBody(?string $shape = null): array
    {
        return [
            'trip' => [
                'status' => 0,
                'status_message' => 'Found route between points',
                'units' => 'kilometers',
                'summary' => [
                    'length' => 12.3456,
                    'time' => 2345.1,
                ],
                'legs' => [
                    [
                        'shape' => $shape ?? EncodedPolyline::encode($this->sampleCoordinates(), 6),
                        'summary' => [
                            'length' => 12.3456,
                            'time' => 2345.1,
                        ],
                    ],
                ],
            ],
        ];
    }

    public function test_valhalla_provider_returns_normalized_route_from_mocked_http(): void
    {
        $this->setRoutingProvider('valhalla', [
            'valhalla_base_url' => 'http://valhalla.test:8002',
        ]);

        Http::fake([
            'valhalla.test:8002/route' => Http::response($this->valhallaSuccessBody(), 200),
        ]);

        $response = $this->postJson('/api/routes', $this->validPayload());

        $response
            ->assertOk()
            ->assertJson([
                'provider' => 'valhalla',
                'distance_meters' => 12345.6,
                'duration_seconds' => 2345.1,
                'geometry' => [
                    'type' => 'LineString',
                ],
                'elevation' => [
                    'available' => false,
                ],
            ]);

        $coordinates = $response->json('geometry.coordinates');
        $this->assertIsArray($coordinates);
        $this->assertCount(3, $coordinates);
        $this->assertEqualsWithDelta(-0.1278, $coordinates[0][0], 0.000001);
        $this->assertEqualsWithDelta(51.5074, $coordinates[0][1], 0.000001);
        $this->assertEqualsWithDelta(-1.2577, $coordinates[2][0], 0.000001);
        $this->assertEqualsWithDelta(51.7520, $coordinates[2][1], 0.000001);

        Http::assertSent(function ($request) {
            return $request->url() === 'http://valhalla.test:8002/route'
                && $request['costing'] === 'motorcycle'
                && $request['units'] === 'kilometers'
                && $request['directions_type'] === 'none'
                && $request['shape_format'] === 'polyline6'
                && $request['locations'][0]['lat'] === 51.5074
                && $request['locations'][0]['lon'] === -0.1278
                && $request['locations'][1]['lat'] === 51.752
                && $request['locations'][1]['lon'] === -1.2577;
        });
    }

    public function test_valhalla_includes_waypoints_and_avoid_options_in_upstream_request(): void
    {
        $this->setRoutingProvider('valhalla', [
            'valhalla_base_url' => 'http://valhalla.test:8002',
        ]);

        Http::fake([
            'valhalla.test:8002/route' => Http::response($this->valhallaSuccessBody(), 200),
        ]);

        $this->postJson('/api/routes', array_merge($this->validPayload(), [
            'waypoints' => [
                ['longitude' => -0.5, 'latitude' => 51.6],
            ],
            'avoid' => ['highway', 'ferry'],
        ]))->assertOk();

        Http::assertSent(function ($request) {
            return $request->url() === 'http://valhalla.test:8002/route'
                && count($request['locations']) === 3
                && $request['locations'][1]['lat'] === 51.6
                && $request['locations'][1]['lon'] === -0.5
                && $request['costing_options']['motorcycle']['use_highways'] === 0
                && $request['costing_options']['motorcycle']['use_ferry'] === 0
                && ! isset($request['costing_options']['motorcycle']['use_tolls']);
        });
    }

    public function test_valhalla_rejects_invalid_coordinates_without_calling_provider(): void
    {
        Http::fake();

        $this->setRoutingProvider('valhalla', [
            'valhalla_base_url' => 'http://valhalla.test:8002',
        ]);

        $response = $this->postJson('/api/routes', [
            'origin_longitude' => 200,
            'origin_latitude' => 51.5,
            'destination_longitude' => -1.25,
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'origin_longitude',
                'destination_latitude',
            ]);

        Http::assertNothingSent();
    }

    public function test_valhalla_missing_url_returns_configuration_error(): void
    {
        Http::fake();

        $this->setRoutingProvider('valhalla', [
            'valhalla_base_url' => '',
        ]);

        $response = $this->postJson('/api/routes', $this->validPayload());

        $response
            ->assertStatus(503)
            ->assertJson([
                'message' => 'Valhalla base URL is missing or invalid.',
            ]);

        Http::assertNothingSent();
    }

    public function test_valhalla_invalid_url_returns_configuration_error(): void
    {
        Http::fake();

        $this->setRoutingProvider('valhalla', [
            'valhalla_base_url' => 'not-a-url',
        ]);

        $response = $this->postJson('/api/routes', $this->validPayload());

        $response
            ->assertStatus(503)
            ->assertJson([
                'message' => 'Valhalla base URL is missing or invalid.',
            ]);

        Http::assertNothingSent();
    }

    public function test_valhalla_no_route_returns_unprocessable(): void
    {
        $this->setRoutingProvider('valhalla', [
            'valhalla_base_url' => 'http://valhalla.test:8002',
        ]);

        Http::fake([
            'valhalla.test:8002/route' => Http::response([
                'error_code' => 171,
                'error' => 'No suitable edges near location',
                'status_code' => 400,
            ], 400),
        ]);

        $response = $this->postJson('/api/routes', $this->validPayload());

        $response
            ->assertUnprocessable()
            ->assertJson([
                'message' => 'No route could be found between these points.',
            ]);

        $this->assertStringNotContainsString('No suitable edges', $response->getContent());
    }

    public function test_valhalla_timeout_returns_safe_error(): void
    {
        $this->setRoutingProvider('valhalla', [
            'valhalla_base_url' => 'http://valhalla.test:8002',
        ]);

        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException(
                'cURL error 28: Operation timed out after 15000 milliseconds',
            );
        });

        $response = $this->postJson('/api/routes', $this->validPayload());

        $response
            ->assertStatus(503)
            ->assertJson([
                'message' => 'The routing provider is currently unavailable.',
            ]);

        $this->assertStringNotContainsString('Operation timed out', $response->getContent());
        $this->assertStringNotContainsString('cURL error 28', $response->getContent());
    }

    public function test_valhalla_connection_failure_returns_safe_error(): void
    {
        $this->setRoutingProvider('valhalla', [
            'valhalla_base_url' => 'http://valhalla.test:8002',
        ]);

        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('Could not resolve host');
        });

        $response = $this->postJson('/api/routes', $this->validPayload());

        $response
            ->assertStatus(503)
            ->assertJson([
                'message' => 'The routing provider is currently unavailable.',
            ]);

        $this->assertStringNotContainsString('Could not resolve host', $response->getContent());
    }

    public function test_valhalla_malformed_response_returns_safe_error(): void
    {
        $this->setRoutingProvider('valhalla', [
            'valhalla_base_url' => 'http://valhalla.test:8002',
        ]);

        Http::fake([
            'valhalla.test:8002/route' => Http::response(['unexpected' => true], 200),
        ]);

        $response = $this->postJson('/api/routes', $this->validPayload());

        $response
            ->assertStatus(502)
            ->assertJson([
                'message' => 'The routing provider returned an invalid response.',
            ]);

        $this->assertStringNotContainsString('unexpected', $response->getContent());
    }

    public function test_valhalla_invalid_polyline_returns_safe_error(): void
    {
        $this->setRoutingProvider('valhalla', [
            'valhalla_base_url' => 'http://valhalla.test:8002',
        ]);

        Http::fake([
            'valhalla.test:8002/route' => Http::response($this->valhallaSuccessBody('a'), 200),
        ]);

        $response = $this->postJson('/api/routes', $this->validPayload());

        $response
            ->assertStatus(502)
            ->assertJson([
                'message' => 'The routing provider returned invalid route geometry.',
            ]);
    }

    public function test_mapbox_remains_selectable_when_valhalla_is_installed(): void
    {
        $this->setRoutingProvider('mapbox', [
            'secret_token' => 'test-secret-token-do-not-leak',
        ]);

        Http::fake([
            'api.mapbox.com/directions/v5/*' => Http::response([
                'code' => 'Ok',
                'routes' => [
                    [
                        'distance' => 10,
                        'duration' => 20,
                        'geometry' => [
                            'type' => 'LineString',
                            'coordinates' => [[-0.1, 51.5], [-1.2, 51.7]],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->postJson('/api/routes', $this->validPayload())
            ->assertOk()
            ->assertJson([
                'provider' => 'mapbox',
                'distance_meters' => 10,
                'duration_seconds' => 20,
            ]);
    }
}
