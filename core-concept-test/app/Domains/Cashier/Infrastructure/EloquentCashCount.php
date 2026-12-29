<?php

namespace App\Domains\Cashier\Infrastructure;

use Illuminate\Database\Eloquent\Model;

class EloquentCashCount extends Model
{
    protected $table = 'cash_counts';

    protected $guarded = [];

    protected $casts = [
        'organization_id' => 'integer', 'site_id' => 'integer', 'cash_session_id' => 'integer',
        'counted_by' => 'integer', 'reviewed_by' => 'integer',
        'declared_amount' => 'decimal:4', 'expected_amount' => 'decimal:4', 'difference' => 'decimal:4',
        'reviewed_at' => 'datetime', 'denominations' => 'array',
    ];
}
