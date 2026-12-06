<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venue_financial_statements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('gross_collected', 14, 2)->default(0);
            $table->decimal('refunds_processed', 14, 2)->default(0);
            $table->decimal('fee_rate', 5, 2)->default(5.00);
            $table->decimal('platform_fee', 14, 2)->default(0);
            $table->decimal('owner_net', 14, 2)->default(0);
            $table->unsignedInteger('payment_count')->default(0);
            $table->unsignedInteger('refund_count')->default(0);
            $table->string('status')->default('reconciled');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['venue_id', 'period_start', 'period_end'], 'uniq_venue_finance_period');
            $table->index(['venue_id', 'status']);
        });

        Schema::create('venue_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 32)->unique();
            $table->foreignId('venue_financial_statement_id')->unique('uniq_withdrawal_statement')
                ->constrained('venue_financial_statements')->cascadeOnDelete();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('provider')->default('vietqr_pro');
            $table->string('bank_code', 20);
            $table->text('account_number');
            $table->text('account_name');
            $table->string('status')->default('queued');
            $table->string('provider_reference')->nullable()->index();
            $table->text('failure_reason')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['venue_id', 'status']);
            $table->index(['owner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venue_withdrawals');
        Schema::dropIfExists('venue_financial_statements');
    }
};
