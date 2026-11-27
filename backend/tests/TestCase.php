<?php

namespace Tests;

use App\Contracts\RoutingProvider;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * @param  array<string, mixed>  $options
     */
    protected function setRoutingProvider(string $provider, array $options = []): void
    {
        config([
            'routing.provider' => $provider,
            'routing.mapbox.secret_token' => $options['secret_token'] ?? config('routing.mapbox.secret_token'),
            'routing.valhalla.base_url' => $options['valhalla_base_url'] ?? config('routing.valhalla.base_url'),
            'routing.valhalla.costing' => $options['valhalla_costing'] ?? config('routing.valhalla.costing'),
        ]);

        $this->app->forgetInstance(RoutingProvider::class);
    }
}
