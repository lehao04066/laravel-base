<?php

namespace App\Http\Controllers;

use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminStaffController extends Controller
{
    public function index()
    {
        $profiles = StaffProfile::with(['user', 'venue'])
            ->whereIn('venue_id', $this->accessibleVenueIds())
            ->latest()
            ->get();
        $venues = $this->accessibleVenues()->orderBy('name')->get();

        return view('admin.staff', compact('profiles', 'venues'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8'],
            'venue_id' => ['required', 'integer', 'exists:venues,id'],
            'position' => ['required', Rule::in(array_keys(StaffProfile::POSITIONS))],
        ]);
        $this->authorizeVenue((int) $data['venue_id']);

        DB::transaction(function () use ($data): void {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'role' => 'staff',
                'is_active' => true,
            ]);

            $user->staffProfile()->create([
                'venue_id' => $data['venue_id'],
                'position' => $data['position'],
                'employee_code' => 'NV-'.Str::upper(Str::random(6)),
                'hire_date' => today(),
            ]);
        });

        return back()->with('success', 'Đã tạo tài khoản nhân viên.');
    }

    public function update(Request $request, StaffProfile $profile)
    {
        $this->authorizeVenue((int) $profile->venue_id);
        $data = $request->validate([
            'position' => ['required', Rule::in(array_keys(StaffProfile::POSITIONS))],
        ]);

        $profile->update($data);

        return back()->with('success', 'Đã cập nhật quyền nhân viên.');
    }

    public function toggle(StaffProfile $profile)
    {
        $this->authorizeVenue((int) $profile->venue_id);
        $profile->user->update(['is_active' => ! $profile->user->is_active]);

        return back()->with('success', $profile->user->is_active ? 'Đã mở khóa nhân viên.' : 'Đã khóa nhân viên.');
    }
}
