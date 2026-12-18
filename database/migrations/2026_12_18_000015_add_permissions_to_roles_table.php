<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('roles', 'permissions')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->json('permissions')->nullable();
            });
        }

        $now = now();
        foreach ([
            ['name' => 'receptionist', 'display_name' => 'Lễ tân', 'description' => 'Quyền thao tác lễ tân', 'permissions' => ['check_in', 'walk_in']],
            ['name' => 'cashier', 'display_name' => 'Thu ngân', 'description' => 'Quyền thao tác thu ngân', 'permissions' => ['payment']],
        ] as $role) {
            DB::table('roles')->insertOrIgnore([
                'name' => $role['name'],
                'display_name' => $role['display_name'],
                'description' => $role['description'],
                'permissions' => json_encode($role['permissions'], JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('roles', 'permissions')) {
            Schema::table('roles', function (Blueprint $table): void {
                $table->dropColumn('permissions');
            });
        }
    }
};
