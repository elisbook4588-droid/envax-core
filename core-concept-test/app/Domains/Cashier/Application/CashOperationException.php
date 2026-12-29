<?php

namespace App\Domains\Cashier\Application;

use RuntimeException;

class CashOperationException extends RuntimeException
{
    public function __construct(public readonly string $error, string $message)
    {
        parent::__construct($message);
    }
}
