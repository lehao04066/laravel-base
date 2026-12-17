<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recurring_contracts', function (Blueprint $table): void {
            $table->string('frequency', 20)->default('weekly')->after('venue_id');
            $table->unsignedTinyInteger('day_of_month')->nullable()->after('day_of_week');
        });

        Schema::create('booking_service_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('product_name');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 12, 2);
            $table->timestamp('inventory_released_at')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_service_items');

        Schema::table('recurring_contracts', function (Blueprint $table): void {
            $table->dropColumn(['frequency', 'day_of_month']);
        });
    }
};
