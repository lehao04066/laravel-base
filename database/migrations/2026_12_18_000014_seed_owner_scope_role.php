<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->insertOrIgnore([
            'name' => 'owner',
            'display_name' => 'Chủ sân',
            'description' => 'Xem doanh thu và tài chính các cụm được phân công',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Preserve role assignments and seeded data during rollback.
    }
};
