<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venue_operation_plans', function (Blueprint $table): void {
            $table->dateTime('restore_at')->nullable()->after('effective_at');
        });
    }

    public function down(): void
    {
        Schema::table('venue_operation_plans', function (Blueprint $table): void {
            $table->dropColumn('restore_at');
        });
    }
};
