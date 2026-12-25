@extends('layouts.main')

@section('title', 'Đổi giờ / sân · '.$booking->booking_code)

@section('content')
<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl sm:p-8">
        <a href="{{ route('my-bookings.show', $booking->booking_code) }}" class="text-sm font-semibold text-blue-700 hover:underline">← Quay lại đơn đặt sân</a>
        <h1 class="mt-3 text-2xl font-extrabold text-slate-900">Đổi giờ hoặc sân</h1>
        <p class="mt-1 text-sm text-slate-600">Đơn <strong>{{ $booking->booking_code }}</strong> · {{ $booking->venue->name }}</p>

        <div class="mt-5 rounded-2xl border border-blue-100 bg-blue-50 p-4 text-sm text-blue-950">
            <strong>Lịch hiện tại:</strong> {{ $currentItem->court->name }} ·
            {{ $booking->booking_date->format('d/m/Y') }} ·
            {{ \App\Support\CourtTime::display($currentItem->start_time) }}–{{ \App\Support\CourtTime::display($currentItem->end_time) }}
            <span class="mt-1 block text-xs text-blue-800">Thời lượng {{ (int) $currentItem->duration_minutes }} phút. Giá và số tiền còn phải trả sẽ được tính lại theo lịch mới.</span>
        </div>

        @if(session('error'))
            <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm font-semibold text-rose-700">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('my-bookings.reschedule.store', $booking->booking_code) }}" class="mt-6 space-y-4">
            @csrf
            @include('components.booking-reschedule-picker', [
                'pickerId' => 'customer-reschedule-picker',
                'availabilityUrl' => $availabilityUrl,
                'currentCourtId' => $currentItem->court_id,
                'currentDate' => old('booking_date', $booking->booking_date->toDateString()),
            ])
            <label class="block text-sm font-semibold text-slate-700">
                Lý do đổi lịch (không bắt buộc)
                <textarea name="reason" rows="3" maxlength="255" class="mt-1 w-full rounded-xl border-slate-200 text-sm" placeholder="Ví dụ: Tôi muốn đổi sang khung giờ khác">{{ old('reason') }}</textarea>
            </label>
            <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('my-bookings.show', $booking->booking_code) }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700">Quay lại</a>
                <button type="submit" data-reschedule-submit disabled class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">Xác nhận đổi lịch</button>
            </div>
        </form>
    </div>
</div>
@endsection
