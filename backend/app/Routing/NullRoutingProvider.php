<?php

namespace App\Routing;

use App\Contracts\RoutingProvider;

class NullRoutingProvider implements RoutingProvider
{
    public function name(): string
    {
        return 'none';
    }

    public function route(RouteRequest $request): RouteResult
    {
        throw new RoutingConfigurationException(
            'No routing provider is configured. Set ROUTING_PROVIDER to mapbox or valhalla.',
        );
    }
}
