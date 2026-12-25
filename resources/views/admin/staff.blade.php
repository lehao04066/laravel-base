@extends('layouts.admin')

@section('title', 'Nhân Viên - GoSport Admin')
@section('page_title', 'Nhân Viên Cụm Sân & Phân Quyền')

@section('content')
<div class="space-y-6">
    <form method="POST" action="{{ route('admin.staff.store') }}" class="grid gap-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:grid-cols-7">
        @csrf
        <input name="name" value="{{ old('name') }}" placeholder="Họ tên" class="rounded-xl border-slate-200 text-sm">
        <input name="email" value="{{ old('email') }}" placeholder="Email" class="rounded-xl border-slate-200 text-sm">
        <input name="phone" value="{{ old('phone') }}" placeholder="SĐT" class="rounded-xl border-slate-200 text-sm">
        <input type="password" name="password" placeholder="Mật khẩu (≥ 8 ký tự)" class="rounded-xl border-slate-200 text-sm">
        <select name="venue_id" class="rounded-xl border-slate-200 text-sm">
            @foreach($venues as $venue)
                <option value="{{ $venue->id }}">{{ $venue->name }}</option>
            @endforeach
        </select>
        <select name="position" class="rounded-xl border-slate-200 text-sm">
            @foreach(\App\Models\StaffProfile::POSITIONS as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
        <button class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white">Thêm nhân viên</button>
    </form>

    <p class="text-xs text-slate-500">Lễ tân &amp; Thu ngân: check-in, tạo đơn tại quầy, gia hạn và thu/chốt tiền.</p>

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">Nhân viên</th>
                    <th class="px-4 py-3 text-left">Cụm sân</th>
                    <th class="px-4 py-3 text-left">Vị trí / quyền</th>
                    <th class="px-4 py-3 text-left">Trạng thái</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($profiles as $profile)
                    <tr>
                        <td class="px-4 py-3"><b>{{ $profile->user->name }}</b><span class="block text-xs text-slate-400">{{ $profile->employee_code }} · {{ $profile->user->email }}</span></td>
                        <td class="px-4 py-3">{{ $profile->venue?->name }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.staff.update', $profile) }}" class="flex gap-2">
                                @csrf @method('PUT')
                                <select name="position" class="rounded-lg border-slate-200 text-xs">
                                    @foreach(\App\Models\StaffProfile::POSITIONS as $value => $label)
                                        <option value="{{ $value }}" @selected($profile->normalizedPosition() === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button class="text-xs font-bold text-blue-600">Lưu</button>
                            </form>
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.staff.toggle', $profile) }}">
                                @csrf
                                <button class="rounded-full px-3 py-1 text-xs font-bold {{ $profile->user->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $profile->user->is_active ? 'Đang làm · Khóa' : 'Đã khóa · Mở' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-500">Chưa có nhân viên.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
