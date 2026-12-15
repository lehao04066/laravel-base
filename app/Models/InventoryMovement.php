<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    protected $fillable = ['product_id', 'type', 'quantity', 'reference_id', 'note', 'created_by_user_id'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
