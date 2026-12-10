<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class AdminAccountController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeSuperAdmin();

        $search = trim((string) $request->query('search'));
        $role = (string) $request->query('role', 'all');
        $status = (string) $request->query('status', 'all');

        $users = User::query()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            }))
            ->when($role !== 'all', fn ($query) => $query->where('role', $role))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'locked', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.accounts', compact('users', 'search', 'role', 'status'));
    }

    public function toggle(User $user)
    {
        $this->authorizeSuperAdmin();

        abort_if($user->isSuperAdmin(), 403, 'Không thể khóa tài khoản superadmin.');

        $user->update(['is_active' => !$user->is_active]);
        $message = $user->is_active
            ? 'Đã mở khóa tài khoản thành công.'
            : 'Đã khóa tài khoản thành công.';

        return back()->with('success', $message);
    }
}
