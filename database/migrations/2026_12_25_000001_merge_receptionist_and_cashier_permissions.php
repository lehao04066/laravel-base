<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('roles')->where('name', 'receptionist')->exists()) {
            DB::table('roles')->insert([
                'name' => 'receptionist',
                'display_name' => 'Lễ tân & Thu ngân',
                'description' => 'Check-in, tạo đơn tại quầy, gia hạn và thu tiền',
                'permissions' => json_encode(['check_in', 'walk_in', 'payment'], JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return;
        }

        DB::table('roles')->where('name', 'receptionist')->update([
            'display_name' => 'Lễ tân & Thu ngân',
            'description' => 'Check-in, tạo đơn tại quầy, gia hạn và thu tiền',
            'permissions' => json_encode(['check_in', 'walk_in', 'payment'], JSON_THROW_ON_ERROR),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('roles')->where('name', 'receptionist')->update([
            'display_name' => 'Lễ tân',
            'description' => 'Quyền thao tác lễ tân',
            'permissions' => json_encode(['check_in', 'walk_in'], JSON_THROW_ON_ERROR),
            'updated_at' => now(),
        ]);
    }
};
