<?php

namespace App\Routing;

final readonly class RouteResult
{
    /**
     * @param  array{type: string, coordinates: list<array<int, float>>}  $geometry
     * @param  array{available: bool, reason?: string}  $elevation
     * @param  list<array{distance_meters: float, duration_seconds: float, geometry: array{type: string, coordinates: list<array<int, float>>}}>  $alternatives
     */
    public function __construct(
        public string $provider,
        public array $geometry,
        public float $distanceMeters,
        public float $durationSeconds,
        public array $elevation,
        public array $alternatives = [],
    ) {}

    /**
     * @return array{
     *     provider: string,
     *     geometry: array{type: string, coordinates: list<array<int, float>>},
     *     distance_meters: float,
     *     duration_seconds: float,
     *     elevation: array{available: bool, reason?: string},
     *     alternatives: list<array{distance_meters: float, duration_seconds: float, geometry: array{type: string, coordinates: list<array<int, float>>}}>
     * }
     */
    public function toArray(): array
    {
        return [
            'provider' => $this->provider,
            'geometry' => $this->geometry,
            'distance_meters' => $this->distanceMeters,
            'duration_seconds' => $this->durationSeconds,
            'elevation' => $this->elevation,
            'alternatives' => $this->alternatives,
        ];
    }

    /**
     * @return array{available: bool, reason: string}
     */
    public static function unavailableElevation(string $reason): array
    {
        return [
            'available' => false,
            'reason' => $reason,
        ];
    }
}
