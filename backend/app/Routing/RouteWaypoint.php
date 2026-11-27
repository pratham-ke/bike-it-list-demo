<?php

namespace App\Routing;

final readonly class RouteWaypoint
{
    public function __construct(
        public float $longitude,
        public float $latitude,
    ) {}
}
