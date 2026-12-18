<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'received_by_user_id', 'desk_request_id', 'transaction_code', 'booking_id', 'user_id', 'gateway', 'payment_phase', 'amount', 'currency', 'status', 'gateway_transaction_id', 'gateway_response', 'paid_at'];

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_user_id')->withTrashed();
    }

    protected $casts = ['amount' => 'decimal:2', 'gateway_response' => 'array', 'paid_at' => 'datetime'];
}
