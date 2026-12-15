@extends('layouts.admin')

@section('title', 'Khiếu Nại & Hỗ Trợ - GoSport Admin')
@section('page_title', 'Khiếu Nại & Hỗ Trợ')

@section('content')
<div class="space-y-6">
    <div class="border-b border-slate-200 pb-5">
        <h1 class="font-headline text-2xl font-bold text-slate-900">Hộp thư hỗ trợ khách hàng</h1>
        <p class="mt-1 text-sm text-slate-500">Chỉ hiển thị yêu cầu gửi đến cụm sân bạn phụ trách. Quản trị viên tổng có thể xem toàn hệ thống.</p>
    </div>

    <form method="GET" action="{{ route('admin.complaints.index') }}" class="grid gap-3 border-b border-slate-200 pb-5 sm:grid-cols-[minmax(0,1fr)_220px_auto]">
        <select name="venue_id" class="h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
            <option value="">Tất cả cụm sân được phân quyền</option>
            @foreach($venues as $venue)<option value="{{ $venue->id }}" @selected((string) request('venue_id') === (string) $venue->id)>{{ $venue->name }}</option>@endforeach
        </select>
        <select name="status" class="h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
            <option value="">Tất cả trạng thái</option><option value="open" @selected(request('status') === 'open')>Đã tiếp nhận</option><option value="in_review" @selected(request('status') === 'in_review')>Đang xử lý</option><option value="resolved" @selected(request('status') === 'resolved')>Đã giải quyết</option><option value="rejected" @selected(request('status') === 'rejected')>Đã từ chối</option>
        </select>
        <button class="h-11 rounded-xl bg-slate-900 px-5 text-xs font-bold text-white hover:bg-slate-800">Lọc yêu cầu</button>
    </form>

    <div class="overflow-hidden border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase text-slate-500"><tr><th class="px-5 py-3">Yêu cầu</th><th class="px-5 py-3">Khách hàng</th><th class="px-5 py-3">Cụm sân</th><th class="px-5 py-3">Trạng thái</th><th class="px-5 py-3">Xử lý</th></tr></thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($complaints as $complaint)
                        <tr class="align-top">
                            <td class="min-w-80 px-5 py-5"><p class="text-xs font-bold text-blue-600">#{{ $complaint->id }} · {{ strtoupper($complaint->category) }}</p><p class="mt-1 font-bold text-slate-900">{{ $complaint->subject }}</p><p class="mt-2 whitespace-pre-line text-xs leading-5 text-slate-600">{{ $complaint->message }}</p><p class="mt-2 text-[11px] text-slate-400">{{ $complaint->created_at->format('d/m/Y H:i') }}</p></td>
                            <td class="px-5 py-5"><p class="font-semibold text-slate-900">{{ $complaint->user?->name }}</p><p class="text-xs text-slate-500">{{ $complaint->user?->email }}</p></td>
                            <td class="px-5 py-5 text-xs font-semibold text-slate-700">{{ $complaint->venue?->name }}</td>
                            <td class="px-5 py-5"><span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $complaint->status === 'resolved' ? 'bg-emerald-100 text-emerald-700' : ($complaint->status === 'rejected' ? 'bg-rose-100 text-rose-700' : ($complaint->status === 'in_review' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700')) }}">{{ $complaint->status === 'resolved' ? 'Đã giải quyết' : ($complaint->status === 'rejected' ? 'Đã từ chối' : ($complaint->status === 'in_review' ? 'Đang xử lý' : 'Đã tiếp nhận')) }}</span></td>
                            <td class="min-w-72 px-5 py-5">
                                <form method="POST" action="{{ route('admin.complaints.respond', $complaint) }}" class="space-y-2" novalidate>@csrf @method('PATCH')
                                    <select name="status" class="h-10 w-full rounded-lg border border-slate-300 px-3 text-xs"><option value="in_review" @selected($complaint->status === 'in_review')>Đang xử lý</option><option value="resolved" @selected($complaint->status === 'resolved')>Đã giải quyết</option><option value="rejected" @selected($complaint->status === 'rejected')>Từ chối</option></select>
                                    <textarea name="response" rows="3" placeholder="Nội dung phản hồi khách hàng" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">{{ old('response', $complaint->response) }}</textarea>
                                    <button class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-blue-600 px-3 text-xs font-bold text-white hover:bg-blue-700"><span class="material-symbols-outlined text-base">reply</span>Lưu phản hồi</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-16 text-center text-sm text-slate-400">Không có yêu cầu phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4">{{ $complaints->links() }}</div>
    </div>
</div>
@endsection
