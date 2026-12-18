<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->string('value', 255);
            $table->timestamps();
        });

        $now = now();
        DB::table('platform_settings')->insert([
            ['key' => 'booking_cancel_cutoff_hours', 'value' => (string) config('booking.cancellation.cutoff_hours', 24), 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'booking_refund_percentage', 'value' => (string) config('booking.cancellation.refund_percentage', 100), 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
    }
};
