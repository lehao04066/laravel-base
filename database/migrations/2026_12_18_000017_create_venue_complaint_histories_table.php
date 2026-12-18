<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venue_complaint_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('venue_complaint_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('response')->nullable();
            $table->timestamps();
            $table->index(['venue_complaint_id', 'created_at']);
        });

        DB::table('venue_complaints')->orderBy('id')->chunkById(500, function ($complaints): void {
            $now = now();
            DB::table('venue_complaint_histories')->insert($complaints->map(function ($complaint) use ($now): array {
                $eventAt = $complaint->responded_at ?? $complaint->created_at;

                return [
                    'venue_complaint_id' => $complaint->id,
                    'actor_user_id' => $complaint->responded_by ?? $complaint->user_id,
                    'from_status' => null,
                    'to_status' => $complaint->status,
                    'response' => $complaint->response,
                    'created_at' => $eventAt,
                    'updated_at' => $now,
                ];
            })->all());
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venue_complaint_histories');
    }
};
