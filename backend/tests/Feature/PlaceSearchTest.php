<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlaceSearchTest extends TestCase
{
    public function test_search_returns_normalized_places_from_mocked_mapbox(): void
    {
        $this->setRoutingProvider('mapbox', [
            'secret_token' => 'test-secret-token-do-not-leak',
        ]);

        Http::fake([
            'api.mapbox.com/geocoding/v5/*' => Http::response([
                'features' => [
                    [
                        'id' => 'poi.1',
                        'text' => 'San Francisco City Hall',
                        'place_name' => 'San Francisco City Hall, San Francisco, California',
                        'center' => [-122.4192, 37.7792],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/places/search?q=city+hall');

        $response
            ->assertOk()
            ->assertJson([
                'places' => [
                    [
                        'id' => 'poi.1',
                        'name' => 'San Francisco City Hall',
                        'place_name' => 'San Francisco City Hall, San Francisco, California',
                        'longitude' => -122.4192,
                        'latitude' => 37.7792,
                    ],
                ],
            ]);

        $this->assertStringNotContainsString('test-secret-token-do-not-leak', $response->getContent());

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'api.mapbox.com/geocoding/v5/mapbox.places/')
                && $request['country'] === 'us'
                && $request['autocomplete'] === 'true';
        });
    }

    public function test_search_without_token_returns_configuration_error(): void
    {
        Http::fake();

        $this->setRoutingProvider('mapbox', [
            'secret_token' => '',
        ]);

        $this->getJson('/api/places/search?q=city+hall')
            ->assertStatus(503)
            ->assertJson([
                'message' => 'Mapbox secret token is not configured.',
            ]);

        Http::assertNothingSent();
    }

    public function test_search_requires_query(): void
    {
        Http::fake();

        $this->getJson('/api/places/search')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['q']);

        Http::assertNothingSent();
    }

    public function test_reverse_returns_coordinates_when_mapbox_has_no_name(): void
    {
        $this->setRoutingProvider('mapbox', [
            'secret_token' => 'test-secret-token-do-not-leak',
        ]);

        Http::fake([
            'api.mapbox.com/geocoding/v5/*' => Http::response([
                'features' => [],
            ], 200),
        ]);

        $this->getJson('/api/places/reverse?longitude=-122.4192&latitude=37.7792')
            ->assertOk()
            ->assertJson([
                'place' => null,
            ]);
    }

    public function test_nearby_poi_payload_does_not_leak_token(): void
    {
        $this->setRoutingProvider('mapbox', [
            'secret_token' => 'test-secret-token-do-not-leak',
        ]);

        Http::fake([
            'api.mapbox.com/geocoding/v5/*' => Http::response([
                'features' => [
                    [
                        'id' => 'poi.2',
                        'text' => 'Ferry Building',
                        'place_name' => 'Ferry Building, San Francisco',
                        'center' => [-122.393, 37.795],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/places/nearby?longitude=-122.4192&latitude=37.7792');

        $response
            ->assertOk()
            ->assertJsonPath('source', 'mapbox_geocoding_poi')
            ->assertJsonPath('places.0.name', 'Ferry Building');

        $this->assertStringNotContainsString('test-secret-token-do-not-leak', $response->getContent());
    }
}
