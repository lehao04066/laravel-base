<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voucher_redemptions', function (Blueprint $table): void {
            $table->timestamp('released_at')->nullable()->index();
            $table->string('release_reason')->nullable();
        });

        $staleRedemptions = DB::table('voucher_redemptions')
            ->join('bookings', 'bookings.id', '=', 'voucher_redemptions.booking_id')
            ->whereIn('bookings.status', ['cancelled', 'expired'])
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('payment_transactions')
                    ->whereColumn('payment_transactions.booking_id', 'bookings.id')
                    ->where('payment_transactions.status', 'succeeded');
            })
            ->select('voucher_redemptions.id', 'voucher_redemptions.voucher_id')
            ->get();

        $releasedByVoucher = [];
        foreach ($staleRedemptions as $redemption) {
            $updated = DB::table('voucher_redemptions')
                ->where('id', $redemption->id)
                ->whereNull('released_at')
                ->update([
                    'released_at' => now(),
                    'release_reason' => 'Đơn đã bị hủy hoặc hết hạn trước khi thanh toán.',
                ]);

            if ($updated) {
                $releasedByVoucher[$redemption->voucher_id] = ($releasedByVoucher[$redemption->voucher_id] ?? 0) + 1;
            }
        }

        foreach ($releasedByVoucher as $voucherId => $releasedCount) {
            $voucher = DB::table('vouchers')->where('id', $voucherId)->first(['used_count']);
            if ($voucher) {
                DB::table('vouchers')->where('id', $voucherId)->update([
                    'used_count' => max(0, (int) $voucher->used_count - $releasedCount),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('voucher_redemptions', function (Blueprint $table): void {
            $table->dropIndex(['released_at']);
            $table->dropColumn(['released_at', 'release_reason']);
        });
    }
};
