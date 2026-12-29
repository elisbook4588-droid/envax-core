<?php

namespace App\Domains\Cashier\Infrastructure;

use Illuminate\Database\Eloquent\Model;

class EloquentCashSession extends Model
{
    protected $table = 'cash_sessions';

    protected $guarded = [];

    protected $casts = [
        'organization_id' => 'integer', 'site_id' => 'integer', 'user_id' => 'integer',
        'currency' => 'string',
        'opening_amount' => 'decimal:4', 'expected_amount' => 'decimal:4',
        'declared_amount' => 'decimal:4', 'difference' => 'decimal:4',
        'opened_at' => 'datetime', 'closed_at' => 'datetime',
    ];
}
