<?php

namespace App\Routing;

use App\Contracts\RoutingProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class MapboxRoutingProvider implements RoutingProvider
{
    public function name(): string
    {
        return 'mapbox';
    }

    public function route(RouteRequest $request): RouteResult
    {
        $token = config('routing.mapbox.secret_token');

        if (! is_string($token) || trim($token) === '') {
            throw new RoutingConfigurationException('Mapbox secret token is not configured.');
        }

        $url = sprintf(
            '%s/%s/%s',
            rtrim((string) config('routing.mapbox.directions_url'), '/'),
            trim((string) config('routing.mapbox.profile'), '/'),
            $this->coordinatePair($request),
        );

        $query = [
            'geometries' => 'geojson',
            'overview' => 'full',
            'access_token' => $token,
        ];

        $exclude = $this->exclude($request->avoid);

        if ($exclude !== '') {
            $query['exclude'] = $exclude;
        }

        if ($request->alternatives) {
            $query['alternatives'] = 'true';
        }

        try {
            $response = Http::timeout((int) config('routing.mapbox.timeout', 15))
                ->connectTimeout(5)
                ->acceptJson()
                ->get($url, $query);
        } catch (ConnectionException) {
            throw new RoutingException('The routing provider is currently unavailable.', 503);
        } catch (Throwable) {
            throw new RoutingException('The routing provider is currently unavailable.', 503);
        }

        if ($response->failed()) {
            throw new RoutingException(
                $this->messageForStatus((int) $response->status()),
                $this->statusForUpstream((int) $response->status()),
            );
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new RoutingException('The routing provider returned an invalid response.', 502);
        }

        $code = $payload['code'] ?? 'Ok';
        $routes = $payload['routes'] ?? null;

        if ($code !== 'Ok' || ! is_array($routes) || $routes === []) {
            throw new RoutingException('No route could be found between these points.', 422);
        }

        $route = $routes[0];

        if (! is_array($route)) {
            throw new RoutingException('The routing provider returned an invalid response.', 502);
        }

        $alternatives = [];

        foreach (array_slice($routes, 1, 2) as $alternative) {
            if (! is_array($alternative)) {
                continue;
            }

            $alternatives[] = [
                'distance_meters' => $this->numeric($alternative['distance'] ?? null, 'distance'),
                'duration_seconds' => $this->numeric($alternative['duration'] ?? null, 'duration'),
                'geometry' => $this->lineString($alternative['geometry'] ?? null),
            ];
        }

        return new RouteResult(
            provider: $this->name(),
            geometry: $this->lineString($route['geometry'] ?? null),
            distanceMeters: $this->numeric($route['distance'] ?? null, 'distance'),
            durationSeconds: $this->numeric($route['duration'] ?? null, 'duration'),
            elevation: RouteResult::unavailableElevation(
                'Mapbox Directions does not include a route elevation profile.',
            ),
            alternatives: $alternatives,
        );
    }

    private function coordinatePair(RouteRequest $request): string
    {
        $points = [
            [$request->originLongitude, $request->originLatitude],
        ];

        foreach ($request->waypoints as $waypoint) {
            $points[] = [$waypoint->longitude, $waypoint->latitude];
        }

        $points[] = [$request->destinationLongitude, $request->destinationLatitude];

        return implode(';', array_map(
            fn (array $point): string => sprintf(
                '%s,%s',
                $this->formatCoordinate($point[0]),
                $this->formatCoordinate($point[1]),
            ),
            $points,
        ));
    }

    /**
     * @param  list<string>  $avoid
     */
    private function exclude(array $avoid): string
    {
        $map = [
            'highway' => 'motorway',
            'toll' => 'toll',
            'ferry' => 'ferry',
        ];

        $parts = [];

        foreach ($avoid as $item) {
            if (isset($map[$item])) {
                $parts[] = $map[$item];
            }
        }

        return implode(',', array_unique($parts));
    }

    private function formatCoordinate(float $value): string
    {
        return sprintf('%.7F', $value);
    }

    /**
     * @return array{type: string, coordinates: list<array<int, float>>}
     */
    private function lineString(mixed $geometry): array
    {
        if (! is_array($geometry) || ($geometry['type'] ?? null) !== 'LineString') {
            throw new RoutingException('The routing provider returned invalid route geometry.', 502);
        }

        $coordinates = $geometry['coordinates'] ?? null;

        if (! is_array($coordinates) || count($coordinates) < 2) {
            throw new RoutingException('The routing provider returned invalid route geometry.', 502);
        }

        $normalized = [];

        foreach ($coordinates as $coordinate) {
            if (! is_array($coordinate) || count($coordinate) < 2) {
                throw new RoutingException('The routing provider returned invalid route geometry.', 502);
            }

            $normalized[] = [(float) $coordinate[0], (float) $coordinate[1]];
        }

        return [
            'type' => 'LineString',
            'coordinates' => $normalized,
        ];
    }

    private function numeric(mixed $value, string $field): float
    {
        if (! is_numeric($value)) {
            throw new RoutingException("The routing provider returned invalid {$field}.", 502);
        }

        return (float) $value;
    }

    private function messageForStatus(int $status): string
    {
        return match (true) {
            $status === 401, $status === 403 => 'Routing provider authentication failed.',
            $status === 422, $status === 404 => 'No route could be found between these points.',
            $status >= 500 => 'The routing provider is currently unavailable.',
            default => 'The routing request was rejected.',
        };
    }

    private function statusForUpstream(int $status): int
    {
        return match (true) {
            $status === 401, $status === 403 => 503,
            $status >= 500 => 502,
            default => 422,
        };
    }
}
