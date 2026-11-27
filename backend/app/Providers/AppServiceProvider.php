<?php

namespace App\Providers;

use App\Contracts\RoutingProvider;
use App\Routing\MapboxRoutingProvider;
use App\Routing\NullRoutingProvider;
use App\Routing\ValhallaRoutingProvider;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(RoutingProvider::class, function ($app) {
            $provider = $app['config']->get('routing.provider', 'none');

            return match ($provider) {
                'none' => new NullRoutingProvider(),
                'mapbox' => new MapboxRoutingProvider(),
                'valhalla' => new ValhallaRoutingProvider(),
                default => throw new InvalidArgumentException(
                    "Unsupported routing provider [{$provider}].",
                ),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
