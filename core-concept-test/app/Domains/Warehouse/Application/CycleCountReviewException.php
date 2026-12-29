<?php

namespace App\Domains\Warehouse\Application;

use RuntimeException;

class CycleCountReviewException extends RuntimeException
{
    public function __construct(public readonly string $error, string $message)
    {
        parent::__construct($message);
    }
}
