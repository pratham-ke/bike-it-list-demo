<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RouteTest extends TestCase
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
     * @return array<string, mixed>
     */
    private function mapboxSuccessBody(): array
    {
        return [
            'code' => 'Ok',
            'routes' => [
                [
                    'distance' => 12345.6,
                    'duration' => 2345.1,
                    'geometry' => [
                        'type' => 'LineString',
                        'coordinates' => [
                            [-0.1278, 51.5074],
                            [-0.5000, 51.6000],
                            [-1.2577, 51.7520],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function test_route_request_requires_valid_coordinates(): void
    {
        Http::fake();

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

    public function test_none_provider_returns_configuration_error(): void
    {
        Http::fake();

        $this->setRoutingProvider('none');

        $response = $this->postJson('/api/routes', $this->validPayload());

        $response
            ->assertStatus(503)
            ->assertJson([
                'message' => 'No routing provider is configured. Set ROUTING_PROVIDER to mapbox or valhalla.',
            ]);

        Http::assertNothingSent();
    }

    public function test_mapbox_provider_returns_normalized_route_from_mocked_http(): void
    {
        $this->setRoutingProvider('mapbox', [
            'secret_token' => 'test-secret-token-do-not-leak',
        ]);

        Http::fake([
            'api.mapbox.com/directions/v5/*' => Http::response($this->mapboxSuccessBody(), 200),
        ]);

        $response = $this->postJson('/api/routes', $this->validPayload());

        $response
            ->assertOk()
            ->assertJson([
                'provider' => 'mapbox',
                'distance_meters' => 12345.6,
                'duration_seconds' => 2345.1,
                'geometry' => [
                    'type' => 'LineString',
                    'coordinates' => [
                        [-0.1278, 51.5074],
                        [-0.5, 51.6],
                        [-1.2577, 51.7520],
                    ],
                ],
                'elevation' => [
                    'available' => false,
                    'reason' => 'Mapbox Directions does not include a route elevation profile.',
                ],
            ]);

        $this->assertStringNotContainsString(
            'test-secret-token-do-not-leak',
            $response->getContent(),
        );

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'api.mapbox.com/directions/v5/mapbox/driving/')
                && $request['access_token'] === 'test-secret-token-do-not-leak'
                && $request['geometries'] === 'geojson'
                && $request['overview'] === 'full';
        });
    }

    public function test_mapbox_includes_waypoints_and_avoid_options_in_upstream_request(): void
    {
        $this->setRoutingProvider('mapbox', [
            'secret_token' => 'test-secret-token-do-not-leak',
        ]);

        Http::fake([
            'api.mapbox.com/directions/v5/*' => Http::response($this->mapboxSuccessBody(), 200),
        ]);

        $this->postJson('/api/routes', array_merge($this->validPayload(), [
            'waypoints' => [
                ['longitude' => -0.5, 'latitude' => 51.6],
            ],
            'avoid' => ['highway', 'toll'],
            'alternatives' => true,
        ]))->assertOk();

        Http::assertSent(function ($request) {
            return str_contains(
                $request->url(),
                '-0.1278000,51.5074000;-0.5000000,51.6000000;-1.2577000,51.7520000',
            )
                && $request['exclude'] === 'motorway,toll'
                && $request['alternatives'] === 'true';
        });
    }

    public function test_mapbox_preserves_multiple_waypoint_order_in_upstream_path(): void
    {
        $this->setRoutingProvider('mapbox', [
            'secret_token' => 'test-secret-token-do-not-leak',
        ]);

        Http::fake([
            'api.mapbox.com/directions/v5/*' => Http::response($this->mapboxSuccessBody(), 200),
        ]);

        $originDestination = [
            'origin_longitude' => -122.4192,
            'origin_latitude' => 37.7792,
            'destination_longitude' => -121.8914,
            'destination_latitude' => 37.3378,
        ];
        $oakland = ['longitude' => -122.2711, 'latitude' => 37.8044];
        $paloAlto = ['longitude' => -122.161, 'latitude' => 37.4419];

        $this->postJson('/api/routes', array_merge($originDestination, [
            'waypoints' => [$oakland, $paloAlto],
        ]))->assertOk();

        Http::assertSent(function ($request) {
            return str_contains(
                $request->url(),
                '-122.4192000,37.7792000;-122.2711000,37.8044000;-122.1610000,37.4419000;-121.8914000,37.3378000',
            );
        });

        Http::fake([
            'api.mapbox.com/directions/v5/*' => Http::response($this->mapboxSuccessBody(), 200),
        ]);

        $this->postJson('/api/routes', array_merge($originDestination, [
            'waypoints' => [$paloAlto, $oakland],
        ]))->assertOk();

        Http::assertSent(function ($request) {
            return str_contains(
                $request->url(),
                '-122.4192000,37.7792000;-122.1610000,37.4419000;-122.2711000,37.8044000;-121.8914000,37.3378000',
            );
        });
    }

    public function test_invalid_avoid_option_is_rejected(): void
    {
        Http::fake();

        $this->postJson('/api/routes', array_merge($this->validPayload(), [
            'avoid' => ['unpaved'],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['avoid.0']);

        Http::assertNothingSent();
    }

    public function test_mapbox_provider_without_token_returns_configuration_error(): void
    {
        Http::fake();

        $this->setRoutingProvider('mapbox', [
            'secret_token' => '',
        ]);

        $response = $this->postJson('/api/routes', $this->validPayload());

        $response
            ->assertStatus(503)
            ->assertJson([
                'message' => 'Mapbox secret token is not configured.',
            ]);

        Http::assertNothingSent();
    }

    public function test_mapbox_upstream_failure_returns_safe_error(): void
    {
        $this->setRoutingProvider('mapbox', [
            'secret_token' => 'test-secret-token-do-not-leak',
        ]);

        Http::fake([
            'api.mapbox.com/directions/v5/*' => Http::response([
                'code' => 'InvalidToken',
                'message' => 'Not Authorized - Invalid Token',
            ], 401),
        ]);

        $response = $this->postJson('/api/routes', $this->validPayload());

        $response
            ->assertStatus(503)
            ->assertJson([
                'message' => 'Routing provider authentication failed.',
            ]);

        $this->assertStringNotContainsString('Invalid Token', $response->getContent());
        $this->assertStringNotContainsString('test-secret-token-do-not-leak', $response->getContent());
    }

    public function test_mapbox_connection_failure_returns_safe_error(): void
    {
        $this->setRoutingProvider('mapbox', [
            'secret_token' => 'test-secret-token-do-not-leak',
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
        $this->assertStringNotContainsString('test-secret-token-do-not-leak', $response->getContent());
    }

    public function test_mapbox_no_route_returns_unprocessable(): void
    {
        $this->setRoutingProvider('mapbox', [
            'secret_token' => 'test-secret-token-do-not-leak',
        ]);

        Http::fake([
            'api.mapbox.com/directions/v5/*' => Http::response([
                'code' => 'NoRoute',
                'message' => 'No route found',
                'routes' => [],
            ], 200),
        ]);

        $response = $this->postJson('/api/routes', $this->validPayload());

        $response
            ->assertUnprocessable()
            ->assertJson([
                'message' => 'No route could be found between these points.',
            ]);
    }
}
