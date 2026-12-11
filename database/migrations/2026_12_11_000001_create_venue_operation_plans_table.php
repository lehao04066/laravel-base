<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venue_operation_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('venue_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('court_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action'); // deactivate, delete
            $table->dateTime('effective_at');
            $table->text('reason');
            $table->boolean('cancel_bookings')->default(true);
            $table->string('status')->default('pending'); // pending, executed, cancelled
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('affected_booking_count')->default(0);
            $table->dateTime('executed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'effective_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venue_operation_plans');
    }
};
