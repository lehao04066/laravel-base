<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venues', function (Blueprint $table): void {
            $table->unsignedSmallInteger('minimum_booking_minutes')->nullable()->after('slot_duration_minutes');
            $table->unsignedSmallInteger('maximum_advance_days')->nullable()->after('minimum_booking_minutes');
            $table->unsignedSmallInteger('cancellation_cutoff_hours')->nullable()->after('maximum_advance_days');
            $table->decimal('cancellation_refund_percentage', 5, 2)->nullable()->after('cancellation_cutoff_hours');
        });
    }

    public function down(): void
    {
        Schema::table('venues', function (Blueprint $table): void {
            $table->dropColumn([
                'minimum_booking_minutes',
                'maximum_advance_days',
                'cancellation_cutoff_hours',
                'cancellation_refund_percentage',
            ]);
        });
    }
};
