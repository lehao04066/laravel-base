<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('venue_cancellation_policies')) {
            Schema::table('venue_cancellation_policies', function (Blueprint $table): void {
                $table->unique(['venue_id', 'min_hours_before_start'], 'venue_cancel_policy_unique');
                $table->index(['venue_id', 'min_hours_before_start'], 'venue_cancel_policy_venue_hours_index');
            });

            return;
        }

        Schema::create('venue_cancellation_policies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('min_hours_before_start');
            $table->decimal('refund_percentage', 5, 2)->default(0);
            $table->timestamps();

            $table->unique(['venue_id', 'min_hours_before_start'], 'venue_cancel_policy_unique');
            $table->index(['venue_id', 'min_hours_before_start'], 'venue_cancel_policy_venue_hours_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venue_cancellation_policies');
    }
};
