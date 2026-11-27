<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Active routing provider
    |--------------------------------------------------------------------------
    |
    | Supported: none, mapbox, valhalla
    |
    */

    'provider' => env('ROUTING_PROVIDER', 'none'),

    'mapbox' => [
        'secret_token' => env('MAPBOX_SECRET_TOKEN'),
        'directions_url' => env('MAPBOX_DIRECTIONS_URL', 'https://api.mapbox.com/directions/v5'),
        'geocoding_url' => env('MAPBOX_GEOCODING_URL', 'https://api.mapbox.com/geocoding/v5/mapbox.places'),
        'profile' => env('MAPBOX_DIRECTIONS_PROFILE', 'mapbox/driving'),
        'timeout' => (int) env('MAPBOX_HTTP_TIMEOUT', 15),
    ],

    'valhalla' => [
        'base_url' => env('VALHALLA_BASE_URL'),
        'costing' => env('VALHALLA_COSTING', 'motorcycle'),
        'timeout' => (int) env('VALHALLA_HTTP_TIMEOUT', 15),
    ],

];
