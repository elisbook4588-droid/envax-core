<?php

namespace App\Domains\Cashier\Infrastructure;

use Illuminate\Database\Eloquent\Model;

class EloquentCashHandoff extends Model
{
    protected $table = 'cash_handoffs';

    protected $guarded = [];

    protected $casts = [
        'organization_id' => 'integer', 'site_id' => 'integer', 'cash_session_id' => 'integer',
        'from_user_id' => 'integer', 'to_user_id' => 'integer',
        'expected_amount' => 'decimal:4', 'declared_amount' => 'decimal:4', 'difference' => 'decimal:4',
        'denominations' => 'array',
    ];
}
