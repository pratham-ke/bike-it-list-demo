<?php

namespace App\Http\Controllers;

use App\Contracts\RoutingProvider;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    public function __invoke(RoutingProvider $routingProvider): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => 'bike-it-list-api',
            'routing_provider' => $routingProvider->name(),
            'mapbox_secret_configured' => $this->isConfigured(config('routing.mapbox.secret_token')),
            'valhalla_url_configured' => $this->isConfigured(config('routing.valhalla.base_url')),
        ]);
    }

    private function isConfigured(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }
}
