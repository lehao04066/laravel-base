<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $adminRoleId = DB::table('roles')->where('name', 'admin')->value('id');
        if (!$adminRoleId) {
            $adminRoleId = DB::table('roles')->insertGetId([
                'name' => 'admin',
                'display_name' => 'Quản lý cơ sở',
                'description' => 'Quản trị cụm sân và vận hành theo khu vực',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('users')->where('email', 'admin@gosport.vn')->update(['role' => 'super_admin']);

        $managerId = DB::table('users')->where('email', 'manager@gosport.vn')->value('id');
        $venueId = DB::table('venues')->where('slug', 'gosport-arena-cau-giay')->value('id');

        if ($managerId && $venueId) {
            DB::table('role_user')->insertOrIgnore([
                'user_id' => $managerId,
                'role_id' => $adminRoleId,
                'venue_id' => $venueId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        $adminRoleId = DB::table('roles')->where('name', 'admin')->value('id');
        $managerId = DB::table('users')->where('email', 'manager@gosport.vn')->value('id');
        $venueId = DB::table('venues')->where('slug', 'gosport-arena-cau-giay')->value('id');

        if ($adminRoleId && $managerId && $venueId) {
            DB::table('role_user')
                ->where('user_id', $managerId)
                ->where('role_id', $adminRoleId)
                ->where('venue_id', $venueId)
                ->delete();
        }
    }
};
