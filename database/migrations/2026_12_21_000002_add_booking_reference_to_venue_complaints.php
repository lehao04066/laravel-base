<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venue_complaints', function (Blueprint $table): void {
            $table->foreignId('booking_id')->nullable()->after('venue_id')->constrained()->nullOnDelete();
            $table->index(['booking_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('venue_complaints', function (Blueprint $table): void {
            $table->dropIndex(['booking_id', 'created_at']);
            $table->dropConstrainedForeignId('booking_id');
        });
    }
};
