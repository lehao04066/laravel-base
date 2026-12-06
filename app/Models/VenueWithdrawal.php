<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VenueWithdrawal extends Model
{
    protected $fillable = [
        'order_code', 'venue_financial_statement_id', 'venue_id', 'owner_id', 'amount',
        'provider', 'bank_code', 'account_number', 'account_name', 'status',
        'provider_reference', 'failure_reason', 'submitted_at', 'completed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'account_number' => 'encrypted',
        'account_name' => 'encrypted',
        'submitted_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected $hidden = ['account_number', 'account_name'];

    public function statement(): BelongsTo
    {
        return $this->belongsTo(VenueFinancialStatement::class, 'venue_financial_statement_id');
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }
}
