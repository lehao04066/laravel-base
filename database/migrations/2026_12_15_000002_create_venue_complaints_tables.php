<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venue_complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->string('category', 40);
            $table->string('subject');
            $table->text('message');
            $table->string('status', 30)->default('open')->index();
            $table->text('response')->nullable();
            $table->foreignId('responded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['venue_id', 'created_at']);
        });

        Schema::create('venue_complaint_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_complaint_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('recipient_type', 30);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['venue_complaint_id', 'user_id']);
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venue_complaint_recipients');
        Schema::dropIfExists('venue_complaints');
    }
};
