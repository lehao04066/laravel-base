<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venue_locations', function (Blueprint $table): void {
            $table->id();
            $table->string('city', 100);
            $table->string('district', 100);
            $table->timestamps();
            $table->unique(['city', 'district']);
        });

        DB::table('venues')->select('city', 'district')->distinct()->orderBy('city')->orderBy('district')->get()
            ->each(fn ($location) => DB::table('venue_locations')->insertOrIgnore([
                'city' => $location->city ?: 'Chưa phân loại',
                'district' => $location->district ?: 'Chưa phân loại',
                'created_at' => now(),
                'updated_at' => now(),
            ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('venue_locations');
    }
};
