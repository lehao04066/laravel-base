@extends('layouts.main')

@section('title', 'Xem trước lịch định kỳ - GoSport')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-6">
        <a href="{{ route('recurring-bookings.create') }}" class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 hover:underline">
            <span class="material-symbols-outlined text-sm">arrow_back</span> Chỉnh lại lịch
        </a>
        <h1 class="mt-3 font-headline text-3xl font-extrabold text-slate-900">Xem trước lịch định kỳ</h1>
        <p class="mt-2 text-sm text-slate-500">Kiểm tra lịch và ngày bị trùng. Chưa có buổi nào bị giữ sân ở bước xem trước.</p>
    </div>

    <div class="space-y-6">
        <div class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-6 text-sm shadow-sm sm:grid-cols-2">
            <div><span class="text-xs text-slate-500">Cụm sân</span><strong class="mt-1 block text-slate-900">{{ $venue->name }}</strong></div>
            <div><span class="text-xs text-slate-500">Sân con</span><strong class="mt-1 block text-slate-900">{{ $court->name }}</strong></div>
            <div><span class="text-xs text-slate-500">Tần suất</span><strong class="mt-1 block text-slate-900">{{ $data['frequency'] === 'monthly' ? 'Hàng tháng, ngày '.$data['day_of_month'] : 'Hàng tuần' }}</strong></div>
            <div><span class="text-xs text-slate-500">Khung giờ</span><strong class="mt-1 block text-slate-900">{{ $data['start_time'] }} – {{ $data['end_time'] }}</strong></div>
            <div><span class="text-xs text-slate-500">Khoảng thời gian</span><strong class="mt-1 block text-slate-900">{{ \Carbon\Carbon::parse($data['start_date'])->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($data['end_date'])->format('d/m/Y') }}</strong></div>
            <div><span class="text-xs text-slate-500">Tổng số buổi dự kiến</span><strong class="mt-1 block text-blue-700">{{ count($occurrences) }} buổi</strong></div>
        </div>

        @if($conflicts)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-900">
                <h2 class="flex items-center gap-2 font-bold"><span class="material-symbols-outlined">warning</span>Có {{ count($conflicts) }} buổi bị trùng</h2>
                <p class="mt-1 text-xs">Các buổi này sẽ không được tạo. Những buổi còn trống vẫn có thể được xác nhận.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach($conflicts as $conflict)
                        <span class="rounded-lg bg-white px-3 py-1.5 text-xs font-bold text-amber-800">{{ $conflict['label'] }}</span>
                    @endforeach
                </div>
            </div>
        @else
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-emerald-900">
                <h2 class="flex items-center gap-2 font-bold"><span class="material-symbols-outlined">check_circle</span>Không phát hiện buổi bị trùng</h2>
                <p class="mt-1 text-xs">Tất cả các buổi trong khoảng thời gian đang còn trống tại thời điểm kiểm tra.</p>
            </div>
        @endif

        <div class="rounded-2xl border border-blue-100 bg-blue-50 p-5 text-blue-900">
            <p class="font-bold">Cách thanh toán từng buổi</p>
            <p class="mt-1 text-xs leading-5">Gần ngày chơi, mở Lịch định kỳ của tôi và chọn buổi cần đặt. Bạn có thể trả cọc {{ rtrim(rtrim(number_format((float) config('booking.deposit_percentage', 30), 2), '0'), '.') }}% hoặc thanh toán toàn bộ bằng Ví GoSport / VNPay. Sân chỉ được giữ trong 3 phút khi bắt đầu thanh toán VNPay.</p>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 p-5"><h2 class="font-bold text-slate-900">Danh sách buổi dự kiến</h2></div>
            <div class="grid gap-2 p-5 sm:grid-cols-2">
                @foreach($occurrences as $occurrence)
                    <div class="flex items-center justify-between rounded-xl border px-3 py-2 text-xs {{ $occurrence['available'] ? 'border-emerald-100 bg-emerald-50/50 text-emerald-800' : 'border-amber-100 bg-amber-50 text-amber-800' }}">
                        <span class="font-bold">{{ $occurrence['label'] }}</span>
                        <span class="font-semibold">{{ $occurrence['available'] ? 'Còn trống' : 'Bị trùng / không khả dụng' }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <form method="POST" action="{{ route('recurring-bookings.store') }}" class="flex flex-wrap justify-end gap-3">
            @csrf
            @foreach($data as $key => $value)
                @if(is_scalar($value))
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach
            <input type="hidden" name="confirm" value="1">
            <a href="{{ route('recurring-bookings.create') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">Chỉnh lại</a>
            <button class="rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-md hover:bg-emerald-700">
                <span class="material-symbols-outlined mr-1 align-middle text-base">event_available</span>
                Xác nhận tạo lịch
            </button>
        </form>
    </div>
</div>
@endsection
