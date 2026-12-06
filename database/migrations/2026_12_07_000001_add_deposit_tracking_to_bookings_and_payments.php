<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('deposit_percentage', 5, 2)->default(0)->after('final_amount');
            $table->decimal('deposit_amount', 12, 2)->default(0)->after('deposit_percentage');
        });

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->string('payment_phase', 20)->default('full')->after('gateway');
        });
    }

    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropColumn('payment_phase');
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['deposit_percentage', 'deposit_amount']);
        });
    }
};
