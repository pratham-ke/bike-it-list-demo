<?php

namespace App\Contracts;

use App\Routing\RouteRequest;
use App\Routing\RouteResult;

interface RoutingProvider
{
    public function name(): string;

    public function route(RouteRequest $request): RouteResult;
}
