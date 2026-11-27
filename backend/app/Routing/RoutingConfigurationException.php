<?php

namespace App\Routing;

class RoutingConfigurationException extends RoutingException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 503);
    }
}
