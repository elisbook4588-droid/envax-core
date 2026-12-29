<?php

namespace App\Domains\Sales\Application;

use RuntimeException;

class SaleOperationException extends RuntimeException
{
    public function __construct(public readonly string $error, string $message)
    {
        parent::__construct($message);
    }
}
