@extends('layouts.staff')

@section('title', 'Bàn Làm Việc Điều Phối Lịch Sân - GoSport')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-1">
            <div class="mb-2 flex items-center gap-2"><span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold uppercase text-emerald-700">Quick Check-in</span><span class="text-xs text-slate-400">Mã đơn hoặc QR</span></div>
            <h1 class="font-headline text-xl font-bold text-slate-900">Tiếp đón & nhận sân</h1><p class="mt-1 text-xs leading-relaxed text-slate-500">Nhập mã đặt sân hoặc mã token QR của khách để xác nhận check-in.</p>
            <form method="POST" action="{{ route('staff.check-in') }}" class="mt-5 space-y-3" novalidate>@csrf<label class="block text-xs font-bold text-slate-700">Mã vé / token QR</label><div class="relative"><span class="material-symbols-outlined absolute left-3 top-3 text-slate-400">qr_code_scanner</span><input name="ticket_code" autofocus placeholder="GS-... hoặc GSCK-..." class="h-12 w-full rounded-xl border border-slate-300 pl-10 pr-3 text-sm font-mono font-bold focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100"></div>@error('ticket_code')<p class="text-xs font-medium text-rose-600">{{ $message }}</p>@enderror<button class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 text-sm font-bold text-white shadow-md hover:bg-emerald-700"><span class="material-symbols-outlined">login</span>Xác nhận Check-in</button></form>
            <button type="button" id="qr-scan-button" class="mt-2 hidden h-10 w-full items-center justify-center gap-2 rounded-xl border border-emerald-300 text-xs font-bold text-emerald-700"><span class="material-symbols-outlined text-base">photo_camera</span>Quét QR bằng camera</button>
            <video id="qr-scan-video" class="mt-2 hidden w-full rounded-xl" muted playsinline></video>
            <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4 text-xs"><span class="font-bold text-emerald-600"><span class="mr-1 inline-block h-2 w-2 rounded-full bg-emerald-500"></span>Barrier sẵn sàng</span><span class="text-slate-400">Ca lễ tân</span></div>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm lg:col-span-2"><div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"><div><h2 class="font-headline text-xl font-bold text-slate-900">Tổng quan vận hành</h2><p class="text-xs text-slate-500">{{ $date ? 'Lịch sân và thanh toán ngày '.\Carbon\Carbon::parse($date)->format('d/m/Y') : 'Tất cả lịch sân và thanh toán hiện có.' }}</p></div><div class="flex flex-wrap gap-2"><form method="GET" class="flex gap-2"><input type="date" name="date" value="{{ $date }}" class="h-10 rounded-xl border border-slate-300 px-3 text-xs"><button class="rounded-xl bg-slate-900 px-4 text-xs font-bold text-white">Lọc ngày</button>@if($date)<a href="{{ route('staff.dashboard') }}" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-600">Tất cả</a>@endif</form>@if(auth()->user()->isAdmin())<a href="{{ route('admin.schedule.index', ['date' => $date ?: today()->toDateString(), 'period' => 'day']) }}" class="inline-flex items-center gap-1 rounded-xl bg-blue-50 px-3 py-2 text-xs font-bold text-blue-700">Lịch lưới ngày / tuần</a>@endif</div></div><div class="grid grid-cols-2 gap-3 sm:grid-cols-4"><div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="text-[11px] font-bold text-slate-500">Tổng đơn</p><b class="mt-2 block text-2xl text-slate-900">{{ $stats['total'] }}</b></div><div class="rounded-xl border border-blue-100 bg-blue-50 p-4"><p class="text-[11px] font-bold text-blue-600">Đã xác nhận</p><b class="mt-2 block text-2xl text-blue-700">{{ $stats['confirmed'] }}</b></div><div class="rounded-xl border border-violet-100 bg-violet-50 p-4"><p class="text-[11px] font-bold text-violet-600">Đã vào sân</p><b class="mt-2 block text-2xl text-violet-700">{{ $stats['checked_in'] }}</b></div><div class="rounded-xl border border-emerald-100 bg-emerald-50 p-4"><p class="text-[11px] font-bold text-emerald-600">Đã thanh toán</p><b class="mt-2 block text-2xl text-emerald-700">{{ $stats['paid'] }}</b></div></div></section>
    </div>

    <section class="rounded-2xl border border-blue-100 bg-white p-6 shadow-sm">
        <div class="mb-5 flex items-start gap-3">
            <span class="material-symbols-outlined rounded-xl bg-blue-50 p-2 text-blue-700">add_circle</span>
            <div>
                <h2 class="font-headline text-lg font-bold text-slate-900">Tạo đặt sân trực tiếp tại quầy</h2>
                <p class="mt-1 text-xs text-slate-500">Chọn sân và khung giờ. Lịch sẽ được giữ ngay sau khi tạo đơn; xác nhận tiền sau khi thu của khách.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('staff.bookings.walk-in') }}" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            @csrf
            <label class="text-xs font-bold text-slate-700">Khu vực
                <select name="venue_id" id="walk-in-venue" required class="mt-1.5 h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm font-medium">
                    <option value="">Chọn khu vực</option>
                    @foreach($venues as $venue)
                        <option value="{{ $venue->id }}" @selected(old('venue_id') == $venue->id)>{{ $venue->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs font-bold text-slate-700">Sân
                <select name="court_id" id="walk-in-court" required disabled class="mt-1.5 h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm font-medium disabled:cursor-not-allowed disabled:bg-slate-100">
                    <option value="">Trước tiên chọn khu vực</option>
                    @foreach($courts as $court)
                        <option value="{{ $court->id }}" data-venue-id="{{ $court->venue_id }}" @selected(old('court_id') == $court->id)>{{ $court->name ?: 'Sân '.$court->court_number }}</option>
                    @endforeach
                </select>
            </label>
            <div><button type="button" id="desk-now" class="rounded border px-3 py-2">Tìm sân trống ngay</button>
                <span id="desk-now-result" role="status"></span>
            </div>
            <label class="text-xs font-bold text-slate-700">Ngày chơi
                <input type="date" name="booking_date" required min="{{ now()->toDateString() }}" value="{{ old('booking_date', $date ?: now()->toDateString()) }}" class="mt-1.5 h-11 w-full rounded-xl border border-slate-300 px-3 text-sm">
            </label>
            <label class="text-xs font-bold text-slate-700">Giờ bắt đầu
                <input type="time" name="start_time" required step="1800" value="{{ old('start_time', '18:00') }}" class="mt-1.5 h-11 w-full rounded-xl border border-slate-300 px-3 text-sm">
            </label>
            <label class="text-xs font-bold text-slate-700">Giờ kết thúc
                <input type="time" name="end_time" required step="1800" value="{{ old('end_time', '19:00') }}" class="mt-1.5 h-11 w-full rounded-xl border border-slate-300 px-3 text-sm">
            </label>
            <label class="text-xs font-bold text-slate-700">Tên khách hàng
                <input name="customer_name" required maxlength="255" value="{{ old('customer_name') }}" placeholder="Nguyễn Văn A" class="mt-1.5 h-11 w-full rounded-xl border border-slate-300 px-3 text-sm">
            </label>
            <label class="text-xs font-bold text-slate-700">Số điện thoại
                <input name="customer_phone" required maxlength="30" value="{{ old('customer_phone') }}" placeholder="09xxxxxxxx" class="mt-1.5 h-11 w-full rounded-xl border border-slate-300 px-3 text-sm">
            </label>
            <div><button id="desk-contact" type="button" class="rounded border px-3 py-2">Tìm khách theo SĐT</button>
                <span role="status" id="desk-contact-result"></span>
            </div>
            <label class="text-xs font-bold text-slate-700 md:col-span-2">Ghi chú (không bắt buộc)
                <input name="notes" maxlength="500" value="{{ old('notes') }}" placeholder="Yêu cầu của khách" class="mt-1.5 h-11 w-full rounded-xl border border-slate-300 px-3 text-sm">
            </label>
            <div class="flex items-end xl:col-span-4">
                <button class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700">
                    <span class="material-symbols-outlined text-lg">event_available</span>Tạo đơn và giữ sân
                </button>
                <span class="ml-3 self-center text-[11px] text-slate-500">Thanh toán tiền mặt toàn bộ tại quầy.</span>
            </div>
        </form>
    </section>

    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const venueSelect = document.getElementById('walk-in-venue');
        const courtSelect = document.getElementById('walk-in-court');
        if (!venueSelect || !courtSelect) return;
        const form = venueSelect.form;
        const lookup = form.querySelector('#desk-contact');
        const result = form.querySelector('#desk-contact-result');
        lookup.addEventListener('click', async () => {
            const phone = form.elements.customer_phone.value.trim();
            const venue = venueSelect.value;
            if (!venue || !phone) { result.textContent = 'Chọn cụm sân và nhập số điện thoại.'; return; }
            lookup.disabled = true;
            result.textContent = 'Đang tìm khách…';
            try {
                const url = new URL(@js(route('staff.contacts.show')));
                url.search = new URLSearchParams({ venue_id: venue, phone });
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error();
                const { name } = await response.json();
                if (venue !== venueSelect.value || phone !== form.elements.customer_phone.value.trim()) { result.textContent = ''; return; }
                if (name) form.elements.customer_name.value = name;
                result.textContent = name ? 'Đã tìm thấy khách.' : 'Khách mới. Nhập tên để lưu khi tạo đơn.';
            } catch { result.textContent = 'Không tra được khách. Vui lòng thử lại.'; }
            finally { lookup.disabled = false; }
        });
        const allCourts = Array.from(courtSelect.options)
            .filter(option => option.value !== '')
            .map(option => ({
                id: option.value,
                venueId: option.dataset.venueId,
                label: option.textContent,
            }));

        const filterCourts = (resetSelection = false) => {
            const venueId = venueSelect.value;
            const previousCourtId = resetSelection ? '' : courtSelect.value;
            const matchingCourts = allCourts.filter(court => court.venueId === venueId);
            courtSelect.replaceChildren(new Option(venueId ? 'Chọn sân' : 'Trước tiên chọn khu vực', ''));
            matchingCourts.forEach(court => {
                courtSelect.add(new Option(court.label, court.id));
            });
            courtSelect.disabled = venueId === '' || matchingCourts.length === 0;
            if (matchingCourts.some(court => court.id === previousCourtId)) {
                courtSelect.value = previousCourtId;
            }
        };

        const quick = form.querySelector('#desk-now');
        const quickResult = form.querySelector('#desk-now-result');
        quick.addEventListener('click', async () => {
            const venue = venueSelect.value;
            if (!venue) { quickResult.textContent = 'Chọn cụm sân trước.'; return; }
            quick.disabled = true;
            quickResult.textContent = 'Đang kiểm tra lịch…';
            try {
                const url = new URL(@js(route('staff.available-now')));
                url.searchParams.set('venue_id', venue);
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error();
                const data = await response.json();
                if (venueSelect.value !== venue) return;
                form.elements.booking_date.value = data.date;
                form.elements.start_time.value = data.start;
                form.elements.end_time.value = data.end;
                courtSelect.replaceChildren(...data.courts.map(court => new Option(court.name, court.id)));
                courtSelect.disabled = false;
                quickResult.textContent = data.courts.length ? 'Chọn sân để tạo đơn.' : 'Không có sân trống cho lượt này.';
            } catch { quickResult.textContent = 'Không tải được lịch trống.'; }
            finally { quick.disabled = false; }
        });
        for (const name of ['start_time','end_time','booking_date']) {
            form.elements[name].addEventListener('change', () => { filterCourts(); quickResult.textContent = ''; });
        }
        venueSelect.addEventListener('change', () => filterCourts(true));
        filterCourts(false);
    });
    </script>
    @endpush

    <section id="extend-booking" class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm">
        <div class="mb-5 flex items-start gap-3">
            <span class="material-symbols-outlined rounded-xl bg-amber-50 p-2 text-amber-700">more_time</span>
            <div>
                <h2 class="font-headline text-lg font-bold text-slate-900">Gia hạn sân đang sử dụng</h2>
                <p class="mt-1 text-xs text-slate-500">Dùng cho khách đặt online hoặc tại quầy sau khi đã check-in. Hệ thống chỉ gia hạn trên sân đang chơi; nếu khung giờ kế tiếp đã có đơn, hệ thống sẽ báo trùng.</p>
            </div>
        </div>
        @if($extendableItems->isNotEmpty())
            <form method="POST" action="{{ route('staff.bookings.extend') }}" class="grid grid-cols-1 gap-4 md:grid-cols-3">
                @csrf
                <label class="text-xs font-bold text-slate-700 md:col-span-2">Lượt chơi đang sử dụng
                    <select name="booking_item_id" required class="mt-1.5 h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm font-medium">
                        <option value="">Chọn khách / sân</option>
                        @foreach($extendableItems as $item)
                            @php($sourceBooking = $item->booking)
                            @php($bookingSource = $sourceBooking->parent_booking_id ? 'Gia hạn' : ($sourceBooking->created_by_staff_id ? 'Tại quầy' : 'Online'))
                            <option value="{{ $item->id }}" @selected(old('booking_item_id', request('extend_item')) == $item->id)>
                                {{ $bookingSource }} · {{ $sourceBooking->booking_code }} · {{ $sourceBooking->customer_name ?? $sourceBooking->user?->name ?? 'Khách tại quầy' }} · {{ $sourceBooking->venue->name ?? '' }} · {{ $item->court->name ?? 'Sân' }} · đến {{ \App\Support\CourtTime::display($item->end_time) }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs font-bold text-slate-700">Gia hạn thêm
                    <select name="additional_minutes" required class="mt-1.5 h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm">
                        <option value="30" @selected(old('additional_minutes', '60') == '30')>30 phút</option>
                        <option value="60" @selected(old('additional_minutes', '60') == '60')>1 giờ</option>
                        <option value="90" @selected(old('additional_minutes', '60') == '90')>1 giờ 30 phút</option>
                        <option value="120" @selected(old('additional_minutes', '60') == '120')>2 giờ</option>
                    </select>
                </label>
                <div class="flex items-center gap-3 md:col-span-3">
                    <button class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-amber-600 px-5 text-sm font-bold text-white hover:bg-amber-700">
                        <span class="material-symbols-outlined text-lg">more_time</span>Kiểm tra và gia hạn
                    </button>
                    <span class="text-[11px] text-slate-500">Thanh toán tiền mặt tại quầy; nhân viên xác nhận tiền sau khi thu.</span>
                </div>
            </form>
        @else
            <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Hiện chưa có lượt chơi nào đang check-in để gia hạn.</p>
        @endif
    </section>

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"><div class="flex flex-col gap-3 border-b border-slate-100 p-6 md:flex-row md:items-center md:justify-between"><div><h2 class="font-headline text-lg font-bold text-slate-900">Danh sách lịch sân{{ $date ? ' theo ngày đã chọn' : '' }}</h2><p class="text-xs text-slate-500">Toàn bộ lượt đặt sân cần điều phối và đón khách.</p></div><form method="GET" class="flex gap-2"><input type="hidden" name="date" value="{{ $date }}"><input name="search" value="{{ $search }}" placeholder="Mã đơn, tên, SĐT" class="h-10 w-56 rounded-xl border border-slate-300 px-3 text-xs"><button class="rounded-xl bg-slate-900 px-4 text-xs font-bold text-white">Tìm</button></form></div><div class="overflow-x-auto"><table class="w-full text-left text-xs text-slate-600"><thead class="border-b border-slate-100 bg-slate-50 text-[11px] font-bold uppercase text-slate-400"><tr><th class="px-6 py-3">Mã Booking</th><th class="px-6 py-3">Thời gian tạo</th><th class="px-6 py-3">Khách hàng</th><th class="px-6 py-3">Sân / giờ</th><th class="px-6 py-3 text-right">Tổng tiền</th><th class="px-6 py-3 text-center">Trạng thái</th><th class="px-6 py-3 text-right">Tác vụ</th></tr></thead><tbody class="divide-y divide-slate-100">@forelse($bookings as $booking)<tr class="hover:bg-slate-50"><td class="px-6 py-4 font-mono font-bold text-blue-600">{{ $booking->booking_code }}@if($booking->parent_booking_id)<span class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Gia hạn từ {{ $booking->parentBooking?->booking_code }}</span>@endif</td><td class="px-6 py-4 whitespace-nowrap text-slate-500">{{ $booking->created_at?->format('d/m/Y H:i') }}</td><td class="px-6 py-4"><b class="block text-slate-900">{{ $booking->customer_name ?? $booking->user?->name ?? 'Khách hàng' }}</b><span class="text-[11px] text-slate-400">{{ $booking->customer_phone ?? $booking->user?->phone ?? '' }}</span></td><td class="px-6 py-4">@foreach($booking->items as $item)<span class="mb-1 block"><b>{{ $item->court->name ?? 'Sân' }}</b> · {{ \App\Support\CourtTime::display($item->start_time) }} - {{ \App\Support\CourtTime::display($item->end_time) }}</span>@if(!$booking->parent_booking_id && $booking->status === 'checked_in' && auth()->user()->hasStaffPermission('walk_in') && $extendableItems->contains('id', $item->id))<a class="ml-2 inline-flex rounded-lg bg-amber-600 px-2.5 py-1 font-bold text-white hover:bg-amber-700" href="{{ route('staff.dashboard', ['extend_item' => $item->id]) }}#extend-booking">Gia hạn</a>@endif @endforeach</td><td class="px-6 py-4 text-right font-mono font-bold text-slate-900">{{ number_format($booking->final_amount, 0, ',', '.') }}đ<span class="mt-1 block font-sans text-[10px] {{ $booking->payment_status === 'paid' ? 'text-emerald-600' : 'text-amber-600' }}">{{ $booking->payment_status === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán' }}</span></td><td class="px-6 py-4 text-center">@if($booking->status === 'checked_in')<span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-bold text-emerald-700">ĐÃ VÀO SÂN</span>@elseif($booking->status === 'confirmed')<span class="rounded-full bg-blue-100 px-2.5 py-1 text-[10px] font-bold text-blue-700">ĐÃ XÁC NHẬN</span>@else<span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-600">{{ strtoupper($booking->status) }}</span>@endif</td><td class="px-6 py-4">
    <div class="ml-auto flex w-36 flex-col items-stretch gap-2">
        <a class="inline-flex h-9 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-3 text-[11px] font-bold text-blue-700 transition hover:border-blue-300 hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-blue-200" href="{{ route('staff.bookings.bill', $booking->parent_booking_id ?? $booking->id) }}">Chi tiết</a>
        @if(!in_array($booking->status, ['cancelled', 'expired'], true) && $booking->payment_status !== 'paid')
            @if(auth()->user()->hasStaffPermission('payment'))
                <a class="inline-flex h-9 items-center justify-center rounded-lg bg-emerald-600 px-3 text-[11px] font-bold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-200" href="{{ route('staff.bookings.bill', $booking->parent_booking_id ?? $booking->id) }}">Thu tiền ngay</a>
            @else
                <span class="inline-flex h-9 items-center justify-center rounded-lg bg-slate-100 px-3 text-center text-[11px] font-bold text-slate-500" title="Tài khoản chưa được cấp quyền thu tiền">Thu tiền (cần quyền)</span>
            @endif
        @endif
        @if($booking->status === 'confirmed' && $booking->payment_status === 'paid')
            <form method="POST" action="{{ route('staff.check-in') }}" class="w-full">
                @csrf
                <input type="hidden" name="ticket_code" value="{{ $booking->booking_code }}">
                <button class="inline-flex h-9 w-full items-center justify-center rounded-lg bg-emerald-600 px-3 text-[11px] font-bold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-200">Duyệt check-in</button>
            </form>
        @elseif($booking->status === 'checked_in')
            <span class="inline-flex h-9 items-center justify-center rounded-lg bg-violet-50 px-3 text-[11px] font-bold text-violet-700">Đã vào sân</span>
        @endif
        @if($booking->status === 'checked_in' && auth()->user()->hasStaffPermission('check_in'))
            <form method="POST" action="{{ route('staff.bookings.complete', $booking) }}" class="w-full" onsubmit="return confirm('Hoàn tất đơn {{ $booking->booking_code }}?')">
                @csrf
                <button class="inline-flex h-9 w-full items-center justify-center rounded-lg bg-blue-600 px-3 text-[11px] font-bold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-200">Hoàn tất đơn</button>
            </form>
        @endif
        @if(auth()->user()->hasStaffPermission('payment') && $booking->status === 'confirmed' && $booking->payment_status !== 'paid' && in_array($booking->payment_method, ['vietqr', 'cash'], true))
            <form method="POST" action="{{ route('staff.confirm-payment', $booking->id) }}" class="w-full">
                @csrf
                <button class="inline-flex h-9 w-full items-center justify-center rounded-lg bg-blue-600 px-3 text-[11px] font-bold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-200">Xác nhận tiền</button>
            </form>
        @endif
    </div>
</td></tr>@empty<tr><td colspan="7" class="px-6 py-10 text-center text-slate-400">Không có lịch đặt nào.</td></tr>@endforelse</tbody></table></div><div class="p-4">{{ $bookings->links() }}</div></section>
</div>
@push('scripts')
<script>
(() => {
    const input = document.querySelector('input[name="ticket_code"]');
    const form = input?.closest('form');
    if (!input || !form) return;

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'flex h-10 w-full items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 text-xs font-bold text-emerald-700 hover:bg-emerald-100';
    button.innerHTML = '<span class="material-symbols-outlined text-base">photo_camera</span>Mở camera quét QR';
    input.parentElement.insertAdjacentElement('afterend', button);

    let stream;
    button.addEventListener('click', async () => {
        if (!('BarcodeDetector' in window)) {
            alert('Trình duyệt chưa hỗ trợ quét QR bằng camera. Vui lòng dùng Chrome/Edge mới hoặc nhập mã thủ công.');
            return;
        }

        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 z-50 grid place-items-center bg-slate-950/70 p-4';
        modal.innerHTML = '<div class="w-full max-w-md rounded-2xl bg-white p-4 shadow-2xl"><div class="mb-3 flex items-center justify-between"><b class="text-sm text-slate-900">Quét mã QR vé điện tử</b><button type="button" class="close-scan rounded-lg px-2 py-1 text-xl text-slate-400">×</button></div><video class="scan-video aspect-video w-full rounded-xl bg-slate-900 object-cover" autoplay muted playsinline></video><p class="mt-3 text-center text-xs text-slate-500">Đưa mã QR vào giữa khung hình</p></div>';
        document.body.appendChild(modal);
        const video = modal.querySelector('.scan-video');
        const close = () => { stream?.getTracks().forEach(track => track.stop()); modal.remove(); };
        modal.querySelector('.close-scan').addEventListener('click', close);
        modal.addEventListener('click', event => { if (event.target === modal) close(); });

        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } } });
            video.srcObject = stream;
            const detector = new BarcodeDetector({ formats: ['qr_code'] });
            const scan = async () => {
                if (!document.body.contains(modal)) return;
                try {
                    const codes = await detector.detect(video);
                    if (codes.length && codes[0].rawValue) {
                        input.value = codes[0].rawValue.trim();
                        close();
                        form.requestSubmit();
                        return;
                    }
                } catch (_) {}
                requestAnimationFrame(scan);
            };
            video.addEventListener('playing', scan, { once: true });
        } catch (error) {
            close();
            alert('Không thể mở camera. Hãy cấp quyền camera và dùng HTTPS hoặc localhost.');
        }
    });
})();
</script>
@endpush
@push('scripts')
<script>
document.addEventListener('submit', event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.action.includes('/staff/check-in') || form.dataset.confirmed === '1') return;
    event.preventDefault();

    const row = form.closest('tr');
    const cells = row?.querySelectorAll('td');
    const code = form.querySelector('input[name="ticket_code"]')?.value || 'Mã QR vừa quét';
    const customer = cells?.[1]?.innerText.trim() || 'Khách hàng từ mã QR';
    const courtTime = cells?.[2]?.innerText.trim() || 'Thông tin sẽ được kiểm tra từ mã vé';
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 z-[60] grid place-items-center bg-slate-950/70 p-4';
    modal.innerHTML = `<div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <h3 class="text-lg font-black text-slate-900">Bạn có chắc chắn muốn check-in đơn đặt sân #<span data-code></span></h3>
        <div class="mt-4 space-y-2 rounded-xl bg-slate-50 p-4 text-sm text-slate-700">
            <p><b>Sân:</b> <span data-court></span></p>
            <p><b>Khách hàng:</b> <span data-customer></span></p>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <button type="button" class="cancel-check-in rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">Hủy</button>
            <button type="button" class="confirm-check-in rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-700">Xác nhận check-in</button>
        </div>
    </div>`;
    modal.querySelector('[data-code]').textContent = code;
    modal.querySelector('[data-court]').textContent = courtTime;
    modal.querySelector('[data-customer]').textContent = customer;
    document.body.appendChild(modal);
    const close = () => modal.remove();
    modal.querySelector('.cancel-check-in').addEventListener('click', close);
    modal.querySelector('.confirm-check-in').addEventListener('click', () => {
        form.dataset.confirmed = '1';
        close();
        form.submit();
    });
});
</script>
@endpush
@endsection

@push('scripts')
<script>
// Quét mã QR check-in bằng camera (trình duyệt hỗ trợ BarcodeDetector); máy quét USB vẫn gõ thẳng vào ô mã.
(() => {
    const button = document.getElementById('qr-scan-button');
    const video = document.getElementById('qr-scan-video');
    const input = document.querySelector('input[name="ticket_code"]');
    if (!button || !('BarcodeDetector' in window) || !navigator.mediaDevices) return;

    button.classList.remove('hidden');
    button.classList.add('flex');
    button.addEventListener('click', async () => {
        const detector = new BarcodeDetector({ formats: ['qr_code'] });
        const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        video.srcObject = stream;
        video.classList.remove('hidden');
        await video.play();

        const scan = async () => {
            const codes = await detector.detect(video);
            if (codes.length === 0) return requestAnimationFrame(scan);

            stream.getTracks().forEach((track) => track.stop());
            video.classList.add('hidden');
            input.value = codes[0].rawValue;
            input.form.requestSubmit();
        };
        scan();
    });
})();
</script>
@endpush
