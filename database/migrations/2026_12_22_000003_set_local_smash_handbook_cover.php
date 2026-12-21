<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('posts')->where('slug', 'bi-quyet-smash-240kmh')->update([
            'thumbnail' => '/images/smash-handbook-cover.svg',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('posts')->where('slug', 'bi-quyet-smash-240kmh')->update([
            'thumbnail' => 'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?w=800&auto=format&fit=crop&q=80',
            'updated_at' => now(),
        ]);
    }
};
