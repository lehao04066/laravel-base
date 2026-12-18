<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venue_guest_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->string('phone', 30);
            $table->string('name');
            $table->timestamps();
            $table->unique(['venue_id', 'phone']);
        });
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->uuid('desk_request_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropUnique(['desk_request_id']);
            $table->dropColumn('desk_request_id');
        });
        Schema::dropIfExists('venue_guest_contacts');
    }
};
