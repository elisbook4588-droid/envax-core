<?php

namespace App\Domains\Orders\Application;

use RuntimeException;

class OrderOperationException extends RuntimeException
{
    public function __construct(public readonly string $error, string $message)
    {
        parent::__construct($message);
    }
}
