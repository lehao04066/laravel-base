<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\PaymentTransaction;
use Illuminate\Support\Str;

class InvoiceService
{
    /** Issue one idempotent electronic receipt for a fully paid booking. */
    public function issueForBooking(Booking $booking, ?PaymentTransaction $payment = null): Invoice
    {
        $booking->loadMissing(['user', 'venue', 'invoice']);

        $payment ??= $booking->paymentTransactions()
            ->where('status', 'succeeded')
            ->latest('paid_at')
            ->latest('id')
            ->first();

        return Invoice::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'invoice_code' => $booking->invoice?->invoice_code
                    ?? 'INV-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'payment_transaction_id' => $payment?->id,
                'customer_name' => $booking->customer_name ?? $booking->user?->name,
                'customer_phone' => $booking->customer_phone ?? $booking->user?->phone,
                'subtotal' => $booking->total_amount,
                'tax_amount' => 0,
                'total' => $booking->final_amount,
                'payment_method' => $payment?->gateway ?? $booking->payment_method ?? 'cash',
                'status' => 'paid',
            ]
        );
    }
}
