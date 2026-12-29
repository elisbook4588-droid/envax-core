<?php

namespace App\Domains\Cashier\Infrastructure;

use Illuminate\Database\Eloquent\Model;

class EloquentCashExpense extends Model
{
    protected $table = 'cash_expenses';

    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:4', 'cash_session_id' => 'integer', 'created_by' => 'integer',
        'approved_by' => 'integer', 'cash_movement_id' => 'integer',
    ];
}
