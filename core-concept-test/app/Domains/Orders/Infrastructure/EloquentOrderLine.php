<?php

namespace App\Domains\Orders\Infrastructure;

use Illuminate\Database\Eloquent\Model;

class EloquentOrderLine extends Model
{
    protected $table = 'order_lines';
    protected $guarded = [];
    protected $casts = ['order_id' => 'integer', 'product_id' => 'integer', 'quantity_ordered' => 'decimal:4', 'quantity_fulfilled' => 'decimal:4', 'quantity_remaining' => 'decimal:4', 'unit_price' => 'decimal:4'];
}
