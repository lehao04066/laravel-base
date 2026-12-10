<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table): void {
            $table->timestamp('approved_at')->nullable()->after('approved_by_user_id');
            $table->foreignId('rejected_by_user_id')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable()->after('rejected_by_user_id');
            $table->text('rejection_reason')->nullable()->after('rejected_at');
            $table->foreignId('processed_by_user_id')->nullable()->after('rejection_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable()->after('processed_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table): void {
            $table->dropForeign(['rejected_by_user_id']);
            $table->dropForeign(['processed_by_user_id']);
            $table->dropColumn([
                'approved_at',
                'rejected_by_user_id',
                'rejected_at',
                'rejection_reason',
                'processed_by_user_id',
                'processed_at',
            ]);
        });
    }
};
