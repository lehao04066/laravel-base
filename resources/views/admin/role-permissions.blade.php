@extends('layouts.admin')

@section('title', 'Vai trò và quyền - GoSport')
@section('page_title', 'Vai trò và quyền')

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    @if(session('success'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">{{ session('success') }}</div>@endif
    <p class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">Các quyền dưới đây áp dụng đồng loạt cho mọi nhân viên thuộc cùng vị trí. Quyền truy cập cụm sân vẫn bị giới hạn theo phân công nhân viên.</p>
    @foreach($roles as $role)
        <form method="POST" action="{{ route('admin.role-permissions.update', $role) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @csrf @method('PUT')
            <h2 class="text-lg font-bold text-slate-900">{{ $role->display_name }}</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach($permissionLabels as $key => $label)
                    <label class="flex items-center gap-3 rounded-xl border border-slate-100 p-3 text-sm text-slate-700">
                        <input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $role->permissions ?? [], true)) class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            @error('permissions.*')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
            <div class="mt-4 flex justify-end"><button class="rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white">Lưu quyền</button></div>
        </form>
    @endforeach
</div>
@endsection
