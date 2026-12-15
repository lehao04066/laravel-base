<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->text('admin_note')->nullable()->after('notes');
            $table->foreignId('recurring_contract_id')->nullable()->after('parent_booking_id')
                ->constrained('recurring_contracts')->nullOnDelete();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('venue_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        Schema::table('vouchers', function (Blueprint $table) {
            // null = mã dùng chung toàn hệ thống
            $table->foreignId('venue_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        Schema::table('venues', function (Blueprint $table) {
            $table->string('approval_status', 20)->default('approved')->after('is_active')->index();
            $table->json('pending_changes')->nullable()->after('approval_status');
        });

        Schema::create('customer_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('venue_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_notes');

        Schema::table('venues', function (Blueprint $table) {
            $table->dropColumn(['approval_status', 'pending_changes']);
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('venue_id');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('venue_id');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recurring_contract_id');
            $table->dropColumn('admin_note');
        });

        Schema::dropIfExists('notifications');
    }
};
