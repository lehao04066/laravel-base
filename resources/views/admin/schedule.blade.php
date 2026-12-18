@extends('layouts.admin')

@section('title', 'Lịch Sân - GoSport Admin')
@section('page_title', 'Lịch đặt sân')

@php
    $stateStyles = [
        'overdue' => 'bg-rose-500 text-white',
        'ending_soon' => 'bg-amber-400 text-slate-900',
        'playing' => 'bg-emerald-500 text-white',
        'booked' => 'bg-blue-100 text-blue-800',
        'done' => 'bg-slate-200 text-slate-500',
    ];
    $stateLabels = [
        'overdue' => 'Quá giờ trả sân',
        'ending_soon' => 'Sắp hết giờ',
        'playing' => 'Đang chơi',
        'booked' => 'Đã đặt',
        'done' => 'Đã xong',
    ];
@endphp

@push('styles')
    {{-- Tự tải lại mỗi phút để cảnh báo luôn mới --}}
    <meta http-equiv="refresh" content="60">
@endpush

@section('content')
<div class="space-y-6">
    <form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <select name="venue_id" class="rounded-xl border-slate-200 text-sm">
            @foreach($venues as $item)
                <option value="{{ $item->id }}" @selected($venue?->id === $item->id)>{{ $item->name }}</option>
            @endforeach
        </select>
        <select aria-label="Kiểu lịch" name="period"><option value="day">Theo ngày</option><option value="week" @selected($weekly)>Theo tuần</option></select>
        <input type="date"  name="date" value="{{ $date->toDateString() }}" class="rounded-xl border-slate-200 text-sm">
        <button class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white">Xem lịch</button>
        <div class="ml-auto flex flex-wrap gap-2 text-[11px] font-bold">
            @foreach($stateLabels as $state => $label)
                <span class="rounded-full px-2 py-1 {{ $stateStyles[$state] }}">{{ $label }}</span>
            @endforeach
        </div>
    </form>

    @if($alerts->isNotEmpty())
        <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4">
            <p class="mb-2 text-sm font-bold text-amber-800">Cảnh báo (báo trước {{ $warningMinutes }} phút)</p>
            <ul class="space-y-1 text-sm">
                @foreach($alerts as $item)
                    <li>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $stateStyles[$item->state] }}">{{ $stateLabels[$item->state] }}</span>
                        {{ $item->court->name }} · {{ \App\Support\CourtTime::display($item->start_time) }}-{{ \App\Support\CourtTime::display($item->end_time) }} ·
                        <a href="{{ route('admin.bookings.show', $item->booking_id) }}" class="font-mono font-bold text-blue-700">{{ $item->booking->booking_code }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @foreach($days as $day)
    <h2 class="font-bold">{{ $day->format('d/m/Y') }}</h2>
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full text-xs">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="px-3 py-2 text-left">Sân</th>
                    @foreach($hours as $hour)
                        <th class="px-2 py-2">{{ $hour >= 24 ? sprintf('%02d:00 (+%d ngày)', $hour % 24, intdiv($hour, 24)) : sprintf('%02d:00', $hour) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($courts as $court)
                    <tr>
                        <td class="whitespace-nowrap px-3 py-2 font-bold text-slate-700">{{ $court->name }}</td>
                        @foreach($hours as $hour)
                            @php
                                $slotStart = $day->copy()->startOfDay()->addHours($hour);
                                $slotEnd = $slotStart->copy()->addHour();
                                $matches = $court->scheduleItems->filter(function ($item) use ($slotStart, $slotEnd) {
                                    $bookingDate = $item->booking->booking_date->toDateString();
                                    $itemStart = \App\Support\CourtTime::at($bookingDate, (string) $item->start_time);
                                    $itemEnd = \App\Support\CourtTime::at($bookingDate, (string) $item->end_time);
                                    return $itemStart->lt($slotEnd) && $itemEnd->gt($slotStart);
                                });
                            @endphp
                            <td class="px-1 py-1 text-center">
                                @foreach($matches as $item)
                                    <a href="{{ route('admin.bookings.show', $item->booking_id) }}" title="{{ $stateLabels[$item->state] }}" class="block rounded-lg px-1 py-2 font-bold {{ $stateStyles[$item->state] }}">
                                        {{ $item->booking->customer_name ?? $item->booking->user?->name ?? $item->booking->booking_code }}
                                    </a>
                                @endforeach
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td class="p-6 text-center text-slate-500">Chưa có sân nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @endforeach
</div>
@endsection
