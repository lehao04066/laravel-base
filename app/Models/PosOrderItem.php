<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosOrderItem extends Model
{
    protected $fillable = ['pos_order_id', 'product_id', 'quantity', 'unit_price', 'total_price'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
