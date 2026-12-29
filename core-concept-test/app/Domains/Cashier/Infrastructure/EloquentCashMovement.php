<?php

namespace App\Domains\Cashier\Infrastructure;

use Illuminate\Database\Eloquent\Model;

class EloquentCashMovement extends Model
{
    protected $table = 'cash_movements';

    protected $guarded = [];

    protected $casts = [
        'organization_id' => 'integer', 'site_id' => 'integer', 'cash_session_id' => 'integer', 'user_id' => 'integer',
        'amount' => 'decimal:4', 'occurred_at' => 'datetime',
    ];
}
