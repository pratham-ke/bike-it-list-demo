<?php

namespace App\Http\Controllers;

use App\Places\MapboxPlaceClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlaceController extends Controller
{
    public function search(Request $request, MapboxPlaceClient $places): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:200'],
            'proximity_longitude' => ['sometimes', 'numeric', 'between:-180,180'],
            'proximity_latitude' => ['sometimes', 'numeric', 'between:-90,90'],
        ]);

        $results = $places->search(
            $validated['q'],
            isset($validated['proximity_longitude']) ? (float) $validated['proximity_longitude'] : null,
            isset($validated['proximity_latitude']) ? (float) $validated['proximity_latitude'] : null,
        );

        return response()->json(['places' => $results]);
    }

    public function reverse(Request $request, MapboxPlaceClient $places): JsonResponse
    {
        $validated = $request->validate([
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
        ]);

        $place = $places->reverse((float) $validated['longitude'], (float) $validated['latitude']);

        return response()->json([
            'place' => $place,
        ]);
    }

    public function nearby(Request $request, MapboxPlaceClient $places): JsonResponse
    {
        $validated = $request->validate([
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
        ]);

        return response()->json([
            'places' => $places->nearbyPois(
                (float) $validated['longitude'],
                (float) $validated['latitude'],
            ),
            'source' => 'mapbox_geocoding_poi',
        ]);
    }
}
