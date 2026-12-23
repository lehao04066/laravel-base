@extends('layouts.main')

@section('title', 'Đặt lịch sân định kỳ - GoSport')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8" x-data="recurringForm(@js($venues->flatMap(fn ($venue) => $venue->courts->map(fn ($court) => ['id' => $court->id, 'venue_id' => $venue->id, 'label' => $venue->name.' — '.$court->name]))->values()))">
    <div class="mb-6">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 hover:underline">
            <span class="material-symbols-outlined text-sm">arrow_back</span> Quay lại khám phá sân
        </a>
        <h1 class="mt-3 font-headline text-3xl font-extrabold text-slate-900">Đặt lịch sân định kỳ</h1>
        <p class="mt-2 text-sm text-slate-500">Chọn lịch hàng tuần hoặc hàng tháng. Lịch được lưu trước; từng buổi chỉ được giữ sân khi bạn chọn thanh toán gần ngày chơi.</p>
    </div>

    <form method="POST" action="{{ route('recurring-bookings.preview') }}" class="space-y-6 rounded-3xl border border-slate-200 bg-white p-6 shadow-xl sm:p-8" novalidate>
        @csrf
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase text-slate-700">Cụm sân *</label>
                <select name="venue_id" x-model="venueId" @change="courtId = ''" class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                    <option value="">Chọn cụm sân</option>
                    @foreach($venues as $venue)
                        <option value="{{ $venue->id }}">{{ $venue->name }}</option>
                    @endforeach
                </select>
                @error('venue_id')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase text-slate-700">Sân con *</label>
                <select name="court_id" x-model="courtId" class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                    <option value="">Chọn sân con</option>
                    <template x-for="court in filteredCourts" :key="court.id">
                        <option :value="court.id" x-text="court.label"></option>
                    </template>
                </select>
                @error('court_id')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase text-slate-700">Tần suất *</label>
                <select name="frequency" x-model="frequency" class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                    <option value="weekly">Hàng tuần</option>
                    <option value="monthly">Hàng tháng</option>
                </select>
                @error('frequency')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div x-show="frequency === 'weekly'">
                <label class="mb-1.5 block text-xs font-bold uppercase text-slate-700">Ngày cố định hàng tuần *</label>
                <select name="day_of_week" class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                    <option value="1" @selected(old('day_of_week') === '1')>Thứ 2</option>
                    <option value="2" @selected(old('day_of_week') === '2')>Thứ 3</option>
                    <option value="3" @selected(old('day_of_week') === '3')>Thứ 4</option>
                    <option value="4" @selected(old('day_of_week') === '4')>Thứ 5</option>
                    <option value="5" @selected(old('day_of_week') === '5')>Thứ 6</option>
                    <option value="6" @selected(old('day_of_week') === '6')>Thứ 7</option>
                    <option value="0" @selected(old('day_of_week') === '0')>Chủ nhật</option>
                </select>
                @error('day_of_week')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div x-show="frequency === 'monthly'">
                <label class="mb-1.5 block text-xs font-bold uppercase text-slate-700">Ngày trong tháng *</label>
                <input type="number" name="day_of_month" min="1" max="31" value="{{ old('day_of_month', 1) }}" class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                <p class="mt-1 text-[11px] text-slate-400">Nếu tháng không có ngày này, hệ thống dùng ngày cuối tháng.</p>
                @error('day_of_month')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase text-slate-700">Giờ bắt đầu *</label>
                <input type="time" name="start_time" value="{{ old('start_time', '18:00') }}" class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                @error('start_time')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase text-slate-700">Giờ kết thúc *</label>
                <input type="time" name="end_time" value="{{ old('end_time', '19:00') }}" class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                @error('end_time')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase text-slate-700">Ngày bắt đầu *</label>
                <input type="date" name="start_date" value="{{ old('start_date', now()->addDay()->format('Y-m-d')) }}" class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                @error('start_date')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold uppercase text-slate-700">Ngày kết thúc *</label>
                <input type="date" name="end_date" value="{{ old('end_date', now()->addMonths(2)->format('Y-m-d')) }}" class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                @error('end_date')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="rounded-xl border border-blue-100 bg-blue-50 p-4 sm:col-span-2">
                <p class="text-sm font-bold text-blue-900">Ưu đãi lịch định kỳ: giảm {{ rtrim(rtrim(number_format((float) config('booking.recurring_discount_percentage', 5), 2), '0'), '.') }}% mỗi buổi</p>
                <p class="mt-1 text-xs leading-5 text-blue-800">Giá được tính tự động theo bảng giá sân của từng ngày và khung giờ. Bạn không cần nhập giá; khoản giảm sẽ được ghi trực tiếp vào từng đơn đặt.</p>
            </div>
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-bold uppercase text-slate-700">Ghi chú</label>
            <textarea name="notes" rows="3" placeholder="Ghi chú thêm nếu có..." class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm focus:border-blue-600 focus:outline-none">{{ old('notes') }}</textarea>
            @error('notes')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div class="flex justify-end border-t border-slate-100 pt-5">
            <button class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white shadow-md hover:bg-blue-700">
                <span class="material-symbols-outlined text-base">event_repeat</span>
                Xem trước lịch và kiểm tra trùng
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function recurringForm(courts) {
        return {
            venueId: @json(old('venue_id', $selectedVenueId ?? '')),
            courtId: @json(old('court_id', '')),
            frequency: @json(old('frequency', 'weekly')),
            courts,
            get filteredCourts() {
                return this.courts.filter(court => String(court.venue_id) === String(this.venueId));
            },
        };
    }
</script>
@endpush
