<?php

namespace App\Routing;

use RuntimeException;

class RoutingException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 502,
    ) {
        parent::__construct($message, $status);
    }
}
