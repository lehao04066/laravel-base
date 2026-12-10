<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminManagerController extends Controller
{
    public function index()
    {
        $this->authorizeSuperAdmin();

        $admins = User::query()
            ->where('role', 'admin')
            ->orderBy('name')
            ->get();
        $venues = Venue::query()->orderBy('name')->get();
        $adminRoleId = Role::query()->where('name', 'admin')->firstOrFail()->id;
        $assignedVenueIds = DB::table('role_user')
            ->where('role_id', $adminRoleId)
            ->whereNotNull('venue_id')
            ->pluck('venue_id');
        $availableVenues = $venues->whereNotIn('id', $assignedVenueIds);
        $assignments = $admins->mapWithKeys(fn (User $admin) => [
            $admin->id => $admin->managedVenueIds(),
        ]);

        return view('admin.managers', compact('admins', 'venues', 'availableVenues', 'assignments'));
    }

    public function store(Request $request)
    {
        $this->authorizeSuperAdmin();
        $adminRoleId = Role::query()->where('name', 'admin')->firstOrFail()->id;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'venue_id' => [
                'required',
                'integer',
                'exists:venues,id',
                Rule::unique('role_user', 'venue_id')->where(fn ($query) => $query->where('role_id', $adminRoleId)),
            ],
        ], $this->messages());

        DB::transaction(function () use ($data): void {
            $admin = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'role' => 'admin',
            ]);

            $this->syncVenues($admin, [$data['venue_id']]);
        });

        return back()->with('success', 'Đã tạo admin khu vực và phân quyền cụm sân thành công.');
    }

    public function update(Request $request, User $admin)
    {
        $this->authorizeSuperAdmin();
        abort_if(!$admin->isAreaAdmin(), 404);
        $adminRoleId = Role::query()->where('name', 'admin')->firstOrFail()->id;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->id)],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($admin->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'venue_id' => [
                'required',
                'integer',
                'exists:venues,id',
                Rule::unique('role_user', 'venue_id')->where(fn ($query) => $query
                    ->where('role_id', $adminRoleId)
                    ->where('user_id', '!=', $admin->id)),
            ],
        ], $this->messages());

        DB::transaction(function () use ($admin, $data): void {
            $admin->update([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);

            if (!empty($data['password'])) {
                $admin->update(['password' => Hash::make($data['password'])]);
            }

            $this->syncVenues($admin, [$data['venue_id']]);
        });

        return back()->with('success', 'Đã cập nhật admin khu vực và phạm vi quản lý.');
    }

    private function syncVenues(User $admin, array $venueIds): void
    {
        $roleId = Role::query()->where('name', 'admin')->firstOrFail()->id;
        $venueIds = array_values(array_unique(array_map('intval', $venueIds)));

        DB::table('role_user')
            ->where('user_id', $admin->id)
            ->where('role_id', $roleId)
            ->delete();

        if ($venueIds === []) {
            return;
        }

        $now = now();
        DB::table('role_user')->insert(array_map(
            fn (int $venueId) => [
                'user_id' => $admin->id,
                'role_id' => $roleId,
                'venue_id' => $venueId,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $venueIds
        ));
    }

    private function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập họ tên admin.',
            'email.required' => 'Vui lòng nhập email admin.',
            'email.email' => 'Email admin không đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng.',
            'phone.unique' => 'Số điện thoại này đã được sử dụng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
            'venue_id.required' => 'Vui lòng chọn khu vực quản lý.',
            'venue_id.exists' => 'Khu vực được chọn không tồn tại.',
            'venue_id.unique' => 'Khu vực này đã được gán cho một admin khác.',
        ];
    }
}
