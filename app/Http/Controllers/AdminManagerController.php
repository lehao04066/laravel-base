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
        $assignments = $admins->mapWithKeys(fn (User $admin) => [
            $admin->id => $admin->managedVenueIds(),
        ]);

        return view('admin.managers', compact('admins', 'venues', 'assignments'));
    }

    public function store(Request $request)
    {
        $this->authorizeSuperAdmin();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            // Một QTV sân có thể quản lý một hoặc nhiều cụm sân
            'venue_ids' => ['required', 'array', 'min:1'],
            'venue_ids.*' => ['integer', 'exists:venues,id'],
        ], $this->messages());

        DB::transaction(function () use ($data): void {
            $admin = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'role' => 'admin',
            ]);

            $this->syncVenues($admin, $data['venue_ids']);
        });

        return back()->with('success', 'Đã tạo admin khu vực và phân quyền cụm sân thành công.');
    }

    public function update(Request $request, User $admin)
    {
        $this->authorizeSuperAdmin();
        abort_if(!$admin->isAreaAdmin(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->id)],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($admin->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'venue_ids' => ['required', 'array', 'min:1'],
            'venue_ids.*' => ['integer', 'exists:venues,id'],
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

            $this->syncVenues($admin, $data['venue_ids']);
        });

        return back()->with('success', 'Đã cập nhật admin khu vực và phạm vi quản lý.');
    }

    /**
     * Gán lại / thu hồi cụm sân của QTV sân. Có hiệu lực ngay ở request tiếp theo.
     */
    public function updateVenues(Request $request, User $admin)
    {
        $this->authorizeSuperAdmin();
        abort_if(!$admin->isAreaAdmin(), 404);

        $data = $request->validate([
            'venue_ids' => ['nullable', 'array'],
            'venue_ids.*' => ['integer', 'exists:venues,id'],
        ]);
        $this->syncVenues($admin, $data['venue_ids'] ?? []);

        return back()->with('success', "Đã cập nhật cụm sân phụ trách của {$admin->name}.");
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
            'venue_ids.required' => 'Vui lòng chọn ít nhất một cụm sân quản lý.',
            'venue_ids.*.exists' => 'Cụm sân được chọn không tồn tại.',
        ];
    }
}
