<?php

namespace App\Http\Controllers;

use App\Contracts\RoutingProvider;
use App\Http\Requests\CalculateRouteRequest;
use App\Routing\RouteRequest;
use App\Routing\RouteWaypoint;
use Illuminate\Http\JsonResponse;

class RouteController extends Controller
{
    public function store(CalculateRouteRequest $request, RoutingProvider $provider): JsonResponse
    {
        $waypoints = [];

        foreach ($request->validated('waypoints') ?? [] as $waypoint) {
            $waypoints[] = new RouteWaypoint(
                longitude: (float) $waypoint['longitude'],
                latitude: (float) $waypoint['latitude'],
            );
        }

        $result = $provider->route(new RouteRequest(
            originLongitude: (float) $request->validated('origin_longitude'),
            originLatitude: (float) $request->validated('origin_latitude'),
            destinationLongitude: (float) $request->validated('destination_longitude'),
            destinationLatitude: (float) $request->validated('destination_latitude'),
            waypoints: $waypoints,
            avoid: array_values($request->validated('avoid') ?? []),
            alternatives: (bool) $request->boolean('alternatives'),
        ));

        return response()->json($result->toArray());
    }
}
