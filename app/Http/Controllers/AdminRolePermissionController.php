<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\Request;

class AdminRolePermissionController extends Controller
{
    public const PERMISSIONS = [
        'check_in' => 'Check-in khách',
        'walk_in' => 'Tạo đơn tại quầy',
        'payment' => 'Thu và chốt thanh toán',
    ];

    public function index()
    {
        $this->authorizeSuperAdmin();
        $roles = Role::query()->whereIn('name', ['receptionist', 'cashier'])->orderBy('name')->get();

        return view('admin.role-permissions', ['roles' => $roles, 'permissionLabels' => self::PERMISSIONS]);
    }

    public function update(Request $request, Role $role)
    {
        $this->authorizeSuperAdmin();
        abort_unless(in_array($role->name, ['receptionist', 'cashier'], true), 404);
        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'distinct', 'in:check_in,walk_in,payment'],
        ]);
        $role->update(['permissions' => array_values(array_unique($data['permissions'] ?? []))]);

        return back()->with('success', "Đã cập nhật quyền cho vai trò {$role->display_name}; áp dụng ngay cho nhân viên đang dùng vị trí này.");
    }
}
