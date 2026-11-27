<?php

namespace App\Routing;

final readonly class RouteRequest
{
    /**
     * @param  list<RouteWaypoint>  $waypoints
     * @param  list<string>  $avoid
     */
    public function __construct(
        public float $originLongitude,
        public float $originLatitude,
        public float $destinationLongitude,
        public float $destinationLatitude,
        public array $waypoints = [],
        public array $avoid = [],
        public bool $alternatives = false,
    ) {}
}
