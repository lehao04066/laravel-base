<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $profile = $user->profile()->firstOrCreate([], [
            'skill_level' => 'intermediate',
            'play_style' => 'Tấn công Smash',
        ]);

        return view('customer.profile', compact('user', 'profile'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^[0-9]{10,11}$/', Rule::unique('users', 'phone')->ignore($request->user()->id)],
            'skill_level' => ['required', 'string', 'max:50'],
            'play_style' => ['nullable', 'string', 'max:100'],
            'preferred_hand' => ['required', 'in:right,left'],
            'racket_brand' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:1000'],
        ], ['phone.unique' => 'Số điện thoại này đã được tài khoản khác sử dụng.']);

        $user = $request->user();
        $user->update(['name' => $data['name'], 'phone' => $data['phone']]);
        $user->profile()->updateOrCreate([], [
            'skill_level' => $data['skill_level'],
            'play_style' => $data['play_style'] ?? null,
            'preferred_hand' => $data['preferred_hand'],
            'racket_brand' => $data['racket_brand'] ?? null,
            'bio' => $data['bio'] ?? null,
        ]);

        return back()->with('success', 'Đã cập nhật hồ sơ cá nhân.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.current_password' => 'Mật khẩu hiện tại không đúng.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
        ]);

        $request->user()->update(['password' => Hash::make($data['password'])]);

        return back()->with('success', 'Đã đổi mật khẩu thành công.');
    }

}
