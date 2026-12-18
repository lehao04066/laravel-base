<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_service_items', function (Blueprint $table) {
            $table->foreignId('added_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('desk_request_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('booking_service_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('added_by_user_id');
            $table->dropUnique(['desk_request_id']);
            $table->dropColumn('desk_request_id');
        });
    }
};
