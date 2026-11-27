<?php

namespace App\Places;

use App\Routing\RoutingConfigurationException;
use App\Routing\RoutingException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class MapboxPlaceClient
{
    /**
     * @return list<array{id: string, name: string, place_name: string, longitude: float, latitude: float}>
     */
    public function search(string $query, ?float $proximityLongitude = null, ?float $proximityLatitude = null): array
    {
        $query = trim($query);

        if ($query === '') {
            return [];
        }

        $wordCount = preg_match_all('/\S+/u', $query) ?: 0;

        $params = [
            'autocomplete' => $wordCount <= 2 ? 'true' : 'false',
            'limit' => 6,
            'types' => 'poi,place,address,locality,neighborhood',
            'country' => 'us',
        ];

        if ($proximityLongitude !== null && $proximityLatitude !== null) {
            $params['proximity'] = sprintf('%.6F,%.6F', $proximityLongitude, $proximityLatitude);
        }

        return $this->features($this->get($this->endpoint(rawurlencode($query)), $params));
    }

    /**
     * @return array{id: string, name: string, place_name: string, longitude: float, latitude: float}|null
     */
    public function reverse(float $longitude, float $latitude): ?array
    {
        $payload = $this->get(
            $this->endpoint(sprintf('%.6F,%.6F', $longitude, $latitude)),
            [
                'limit' => 1,
                'types' => 'address,poi,place,locality',
            ],
        );

        $features = $this->features($payload);

        return $features[0] ?? null;
    }

    /**
     * @return list<array{id: string, name: string, place_name: string, longitude: float, latitude: float}>
     */
    public function nearbyPois(float $longitude, float $latitude): array
    {
        $payload = $this->get(
            $this->endpoint(sprintf('%.6F,%.6F', $longitude, $latitude)),
            [
                'limit' => 6,
                'types' => 'poi',
            ],
        );

        return $this->features($payload);
    }

    /**
     * @param  array<string, scalar>  $query
     * @return array<string, mixed>
     */
    private function get(string $url, array $query): array
    {
        $token = config('routing.mapbox.secret_token');

        if (! is_string($token) || trim($token) === '') {
            throw new RoutingConfigurationException('Mapbox secret token is not configured.');
        }

        try {
            $response = Http::timeout((int) config('routing.mapbox.timeout', 15))
                ->connectTimeout(5)
                ->acceptJson()
                ->get($url, array_merge($query, ['access_token' => $token]));
        } catch (ConnectionException) {
            throw new RoutingException('The place search service is currently unavailable.', 503);
        } catch (Throwable) {
            throw new RoutingException('The place search service is currently unavailable.', 503);
        }

        if ($response->failed()) {
            $status = (int) $response->status();

            throw new RoutingException(
                match (true) {
                    $status === 401, $status === 403 => 'Place search authentication failed.',
                    $status >= 500 => 'The place search service is currently unavailable.',
                    default => 'The place search request was rejected.',
                },
                match (true) {
                    $status === 401, $status === 403 => 503,
                    $status >= 500 => 502,
                    default => 422,
                },
            );
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new RoutingException('The place search service returned an invalid response.', 502);
        }

        return $payload;
    }

    private function endpoint(string $path): string
    {
        return rtrim((string) config('routing.mapbox.geocoding_url'), '/').'/'.$path.'.json';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array{id: string, name: string, place_name: string, longitude: float, latitude: float}>
     */
    private function features(array $payload): array
    {
        $features = $payload['features'] ?? [];

        if (! is_array($features)) {
            return [];
        }

        $places = [];

        foreach ($features as $feature) {
            if (! is_array($feature)) {
                continue;
            }

            $center = $feature['center'] ?? null;

            if (! is_array($center) || count($center) < 2 || ! is_numeric($center[0]) || ! is_numeric($center[1])) {
                continue;
            }

            $name = $feature['text'] ?? $feature['place_name'] ?? null;
            $placeName = $feature['place_name'] ?? $name;

            if (! is_string($name) || trim($name) === '' || ! is_string($placeName)) {
                continue;
            }

            $id = is_string($feature['id'] ?? null) ? $feature['id'] : sprintf('%.6F,%.6F', $center[0], $center[1]);

            $places[] = [
                'id' => $id,
                'name' => $name,
                'place_name' => $placeName,
                'longitude' => (float) $center[0],
                'latitude' => (float) $center[1],
            ];
        }

        return $places;
    }
}
