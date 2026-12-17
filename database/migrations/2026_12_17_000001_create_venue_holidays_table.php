<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venue_holidays', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->date('holiday_date');
            $table->string('name', 120);
            $table->timestamps();

            $table->unique(['venue_id', 'holiday_date']);
            $table->index(['venue_id', 'holiday_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venue_holidays');
    }
};
