<?php

namespace App\Domains\Orders\Infrastructure;

use Illuminate\Database\Eloquent\Model;

class EloquentOrder extends Model
{
    protected $table = 'orders';
    protected $guarded = [];
    protected $casts = ['organization_id' => 'integer', 'site_id' => 'integer', 'customer_id' => 'integer', 'payment_required' => 'boolean', 'total_amount' => 'decimal:4', 'released_at' => 'datetime'];
}
