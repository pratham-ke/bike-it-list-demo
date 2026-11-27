<?php

namespace App\Routing;

use App\Contracts\RoutingProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

class ValhallaRoutingProvider implements RoutingProvider
{
    public function name(): string
    {
        return 'valhalla';
    }

    public function route(RouteRequest $request): RouteResult
    {
        $baseUrl = $this->baseUrl();
        $costing = $this->costing();

        try {
            $response = Http::timeout((int) config('routing.valhalla.timeout', 15))
                ->connectTimeout(5)
                ->acceptJson()
                ->asJson()
                ->post($baseUrl.'/route', $this->payload($request, $costing));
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

        $trip = $payload['trip'] ?? null;

        if (! is_array($trip)) {
            throw new RoutingException('The routing provider returned an invalid response.', 502);
        }

        $legs = $trip['legs'] ?? null;

        if (! is_array($legs) || $legs === []) {
            throw new RoutingException('No route could be found between these points.', 422);
        }

        return new RouteResult(
            provider: $this->name(),
            geometry: $this->geometryFromLegs($legs),
            distanceMeters: $this->distanceMeters($trip['summary'] ?? null, $trip['units'] ?? 'kilometers'),
            durationSeconds: $this->numeric(($trip['summary'] ?? [])['time'] ?? null, 'duration'),
            elevation: RouteResult::unavailableElevation(
                'Valhalla /route only includes elevation when elevation_interval is requested and the service has elevation data.',
            ),
        );
    }

    private function baseUrl(): string
    {
        $baseUrl = config('routing.valhalla.base_url');

        if (! is_string($baseUrl) || trim($baseUrl) === '') {
            throw new RoutingConfigurationException('Valhalla base URL is missing or invalid.');
        }

        $baseUrl = rtrim(trim($baseUrl), '/');
        $parts = parse_url($baseUrl);

        if ($parts === false || ! isset($parts['scheme'], $parts['host']) || ! in_array($parts['scheme'], ['http', 'https'], true)) {
            throw new RoutingConfigurationException('Valhalla base URL is missing or invalid.');
        }

        return $baseUrl;
    }

    private function costing(): string
    {
        $costing = config('routing.valhalla.costing', 'motorcycle');

        return is_string($costing) && $costing !== '' ? $costing : 'motorcycle';
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(RouteRequest $request, string $costing): array
    {
        $locations = [
            [
                'lat' => $request->originLatitude,
                'lon' => $request->originLongitude,
            ],
        ];

        foreach ($request->waypoints as $waypoint) {
            $locations[] = [
                'lat' => $waypoint->latitude,
                'lon' => $waypoint->longitude,
            ];
        }

        $locations[] = [
            'lat' => $request->destinationLatitude,
            'lon' => $request->destinationLongitude,
        ];

        $payload = [
            'locations' => $locations,
            'costing' => $costing,
            'units' => 'kilometers',
            'directions_type' => 'none',
            'shape_format' => 'polyline6',
        ];

        $options = [];

        if (in_array('highway', $request->avoid, true)) {
            $options['use_highways'] = 0;
        }

        if (in_array('toll', $request->avoid, true)) {
            $options['use_tolls'] = 0;
        }

        if (in_array('ferry', $request->avoid, true)) {
            $options['use_ferry'] = 0;
        }

        if ($options !== []) {
            $payload['costing_options'] = [
                $costing => $options,
            ];
        }

        return $payload;
    }

    /**
     * @param  list<mixed>  $legs
     * @return array{type: string, coordinates: list<array{0: float, 1: float}>}
     */
    private function geometryFromLegs(array $legs): array
    {
        $coordinates = [];

        foreach ($legs as $leg) {
            if (! is_array($leg) || ! is_string($leg['shape'] ?? null) || $leg['shape'] === '') {
                throw new RoutingException('The routing provider returned invalid route geometry.', 502);
            }

            $decoded = EncodedPolyline::decode($leg['shape'], 6);

            if ($coordinates !== [] && $decoded[0] === $coordinates[array_key_last($coordinates)]) {
                array_shift($decoded);
            }

            foreach ($decoded as $coordinate) {
                $coordinates[] = $coordinate;
            }
        }

        if (count($coordinates) < 2) {
            throw new RoutingException('The routing provider returned invalid route geometry.', 502);
        }

        return [
            'type' => 'LineString',
            'coordinates' => $coordinates,
        ];
    }

    private function distanceMeters(mixed $summary, mixed $units): float
    {
        if (! is_array($summary)) {
            throw new RoutingException('The routing provider returned invalid distance.', 502);
        }

        $length = $this->numeric($summary['length'] ?? null, 'distance');
        $unit = is_string($units) ? strtolower($units) : 'kilometers';

        $meters = match ($unit) {
            'km', 'kilometers', 'kilometres' => $length * 1000,
            'mi', 'miles' => $length * 1609.344,
            default => throw new RoutingException('The routing provider returned invalid distance.', 502),
        };

        return round($meters, 3);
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
            $status === 400, $status === 404, $status === 422 => 'No route could be found between these points.',
            $status >= 500 => 'The routing provider is currently unavailable.',
            default => 'The routing request was rejected.',
        };
    }

    private function statusForUpstream(int $status): int
    {
        return match (true) {
            $status >= 500 => 502,
            $status === 400, $status === 404, $status === 422 => 422,
            default => 502,
        };
    }
}
