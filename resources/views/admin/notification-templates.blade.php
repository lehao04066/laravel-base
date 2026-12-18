@extends('layouts.admin')

@section('title', 'Mẫu thông báo - GoSport')
@section('page_title', 'Mẫu thông báo')

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    @if(session('success'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800" role="status">{{ session('success') }}</div>@endif
    @foreach($templates as $template)
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <h2 class="mb-1 text-lg font-bold text-slate-900">{{ $template->name }}</h2>
            <p class="mb-4 text-xs text-slate-500">Biến: {customer}, {booking_code}, {start_time}, {venue}. Nội dung SMS được lưu cấu hình; cần adapter SMS và thông tin nhà cung cấp để gửi.</p>
            <form method="POST" action="{{ route('admin.notification-templates.update', $template) }}" class="space-y-4">@csrf @method('PUT')
                <label class="block text-xs font-bold text-slate-700">Tiêu đề email<input name="subject" required maxlength="255" value="{{ old('subject', $template->subject) }}" class="mt-1 w-full rounded-xl border-slate-200 text-sm">@error('subject')<span class="text-rose-600">{{ $message }}</span>@enderror</label>
                <label class="block text-xs font-bold text-slate-700">Lời chào<input name="greeting" required maxlength="255" value="{{ old('greeting', $template->greeting) }}" class="mt-1 w-full rounded-xl border-slate-200 text-sm">@error('greeting')<span class="text-rose-600">{{ $message }}</span>@enderror</label>
                <label class="block text-xs font-bold text-slate-700">Nội dung<textarea name="body" required maxlength="2000" rows="3" class="mt-1 w-full rounded-xl border-slate-200 text-sm">{{ old('body', $template->body) }}</textarea>@error('body')<span class="text-rose-600">{{ $message }}</span>@enderror</label>
                <label class="block text-xs font-bold text-slate-700">Nhãn nút hành động<input name="action_label" required maxlength="80" value="{{ old('action_label', $template->action_label) }}" class="mt-1 w-full rounded-xl border-slate-200 text-sm">@error('action_label')<span class="text-rose-600">{{ $message }}</span>@enderror</label>
                <label class="block text-xs font-bold text-slate-700">Mẫu SMS (cấu hình, chưa gửi khi chưa có adapter)<textarea name="sms_body" maxlength="500" rows="2" class="mt-1 w-full rounded-xl border-slate-200 text-sm">{{ old('sms_body', $template->sms_body) }}</textarea>@error('sms_body')<span class="text-rose-600">{{ $message }}</span>@enderror</label>
                <div class="flex justify-end"><button class="rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-blue-700">Lưu mẫu</button></div>
            </form>
        </section>
    @endforeach
</div>
@endsection
