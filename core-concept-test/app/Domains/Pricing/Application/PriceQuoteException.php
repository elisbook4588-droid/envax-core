<?php

namespace App\Domains\Pricing\Application;

use RuntimeException;

class PriceQuoteException extends RuntimeException
{
    public function __construct(public readonly string $error, string $message)
    {
        parent::__construct($message);
    }
}
