<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table): void {
            $table->decimal('platform_fee_rate', 5, 2)->nullable()->after('amount');
            $table->decimal('platform_fee_amount', 12, 2)->nullable()->after('platform_fee_rate');
        });

        DB::table('payment_transactions')->whereIn('gateway', ['vnpay', 'momo', 'zalopay', 'vietqr'])
            ->update([
                'platform_fee_rate' => (float) config('platform.fee_rate_percent', 5),
                'platform_fee_amount' => DB::raw('ROUND(amount * '.min(100, max(0, (float) config('platform.fee_rate_percent', 5))).' / 100, 0)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table): void {
            $table->dropColumn(['platform_fee_rate', 'platform_fee_amount']);
        });
    }
};
