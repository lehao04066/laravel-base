<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class AdminAccountController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeSuperAdmin();

        User::where('is_active', false)
            ->whereNotNull('locked_until')
            ->where('locked_until', '<=', now())
            ->update([
                'is_active' => true,
                'locked_until' => null,
                'lock_reason' => null,
                'unlock_reason' => 'Tự động mở khóa khi hết thời hạn.',
            ]);

        $search = trim((string) $request->query('search'));
        $role = (string) $request->query('role', 'all');
        $status = (string) $request->query('status', 'all');

        $users = User::query()
            ->with('wallet')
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

    public function toggle(Request $request, User $user)
    {
        $this->authorizeSuperAdmin();

        abort_if($user->isSuperAdmin(), 403, 'Không thể khóa tài khoản superadmin.');

        if (!$user->is_active) {
            $data = $request->validate([
                'unlock_reason' => ['required', 'string', 'max:1000'],
            ], [
                'unlock_reason.required' => 'Vui lòng nhập lý do mở khóa tài khoản.',
                'unlock_reason.max' => 'Lý do mở khóa không được vượt quá 1.000 ký tự.',
            ]);

            $user->update([
                'is_active' => true,
                'locked_until' => null,
                'lock_reason' => null,
                'unlock_reason' => $data['unlock_reason'],
            ]);

            return back()->with('success', 'Đã mở khóa tài khoản thành công.');
        }

        $data = $request->validate([
            'lock_type' => ['required', 'in:temporary,permanent'],
            'locked_until' => ['required_if:lock_type,temporary', 'nullable', 'date', 'after:now'],
            'lock_reason' => ['required', 'string', 'max:1000'],
        ], [
            'lock_type.required' => 'Vui lòng chọn thời gian khóa.',
            'lock_type.in' => 'Thời gian khóa không hợp lệ.',
            'locked_until.required_if' => 'Vui lòng chọn thời điểm hết khóa.',
            'locked_until.date' => 'Thời điểm hết khóa không hợp lệ.',
            'locked_until.after' => 'Thời điểm hết khóa phải ở tương lai.',
            'lock_reason.required' => 'Vui lòng nhập lý do khóa tài khoản.',
            'lock_reason.max' => 'Lý do khóa không được vượt quá 1.000 ký tự.',
        ]);

        $user->update([
            'is_active' => false,
            'locked_until' => $data['lock_type'] === 'temporary' ? $data['locked_until'] : null,
            'lock_reason' => $data['lock_reason'],
            'unlock_reason' => null,
        ]);

        return back()->with('success', 'Đã khóa tài khoản thành công.');
    }
}
