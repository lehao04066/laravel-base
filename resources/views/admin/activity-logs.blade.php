@extends('layouts.admin')

@section('title', 'Nhật ký hoạt động - GoSport')
@section('page_title', 'Nhật ký hoạt động')

@section('content')
<div class="space-y-5">
    <form method="GET" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
        <select name="venue_id" class="rounded-xl border-slate-200 text-sm">
            <option value="">Tất cả cụm sân</option>
            @foreach($venues as $venue)
                <option value="{{ $venue->id }}" @selected((string)($filters['venue_id'] ?? '') === (string)$venue->id)>{{ $venue->name }}</option>
            @endforeach
        </select>
        <select name="action" class="rounded-xl border-slate-200 text-sm">
            <option value="">Tất cả thao tác</option>
            @foreach(['pricing.updated' => 'Đổi giá', 'pricing.created' => 'Tạo khung giá', 'pricing.deleted' => 'Xóa khung giá', 'booking.cancelled' => 'Hủy đơn', 'booking.rescheduled' => 'Đổi lịch', 'refund.approved' => 'Duyệt hoàn tiền', 'refund.rejected' => 'Từ chối hoàn tiền', 'refund.processed' => 'Xử lý hoàn tiền'] as $key => $label)
                <option value="{{ $key }}" @selected(($filters['action'] ?? '') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="rounded-xl border-slate-200 text-sm" aria-label="Từ ngày">
        <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="rounded-xl border-slate-200 text-sm" aria-label="Đến ngày">
        <button class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white">Lọc nhật ký</button>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="p-4">Thời điểm</th><th class="p-4">Người thao tác</th><th class="p-4">Cụm sân</th><th class="p-4">Thao tác</th><th class="p-4">Chi tiết</th><th class="p-4">Thay đổi</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap p-4 text-slate-600">{{ $log->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i:s') }}</td>
                            <td class="p-4 font-semibold text-slate-800">{{ $log->actor?->name ?? 'Tài khoản đã xóa' }}</td>
                            <td class="p-4">{{ $log->venue?->name ?? 'Toàn hệ thống' }}</td>
                            <td class="p-4"><span class="rounded-lg bg-blue-50 px-2 py-1 text-xs font-bold text-blue-700">{{ $log->action }}</span></td>
                            <td class="max-w-sm p-4 text-slate-700">{{ $log->description }}<span class="mt-1 block text-xs text-slate-400">IP: {{ $log->ip_address ?? '—' }}</span></td>
                            <td class="min-w-56 p-4 text-xs text-slate-600">
                                @if($log->before_data)<div><b>Trước:</b> {{ json_encode($log->before_data, JSON_UNESCAPED_UNICODE) }}</div>@endif
                                @if($log->after_data)<div class="mt-1"><b>Sau:</b> {{ json_encode($log->after_data, JSON_UNESCAPED_UNICODE) }}</div>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-10 text-center text-slate-500">Chưa có nhật ký phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
