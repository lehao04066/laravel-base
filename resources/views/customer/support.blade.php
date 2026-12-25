@extends('layouts.main')

@section('title', 'Hỗ Trợ & Khiếu Nại - GoSport')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-8 border-b border-slate-200 pb-6">
        <p class="text-xs font-bold uppercase tracking-wider text-blue-600">Trung tâm hỗ trợ</p>
        <h1 class="mt-1 font-headline text-3xl font-extrabold text-slate-900">Liên hệ cụm sân</h1>
        <p class="mt-2 max-w-2xl text-sm text-slate-500">Yêu cầu được chuyển trực tiếp đến quản trị viên phụ trách cụm sân và quản trị viên tổng của GoSport.</p>
        <a href="{{ route('customer-support-policy') }}" class="mt-4 inline-flex items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-4 py-2.5 text-xs font-bold text-blue-700 transition hover:bg-blue-100">
            <span class="material-symbols-outlined text-base">support_agent</span>
            Xem chính sách chăm sóc khách hàng
            <span class="material-symbols-outlined text-sm">arrow_forward</span>
        </a>
    </div>

    <div class="grid gap-10 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.35fr)]">
        <section>
            <h2 class="font-headline text-xl font-bold text-slate-900">Gửi yêu cầu mới</h2>
            @if($prefillBooking)
                <div class="mb-4 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
                    Đang khiếu nại đơn <strong>{{ $prefillBooking->booking_code }}</strong> tại {{ $prefillBooking->venue?->name }}.
                </div>
            @endif
            <form method="POST" action="{{ route('support.store') }}" class="mt-5 space-y-4" novalidate>
                @csrf
                @if($prefillBooking)<input type="hidden" name="booking_id" value="{{ $prefillBooking->id }}">@endif
                <label class="block text-xs font-bold text-slate-700">Cụm sân
                    <select name="venue_id" class="mt-1.5 h-12 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                        <option value="">Chọn cụm sân cần liên hệ</option>
                        @foreach($venues as $venue)
                        <option value="{{ $venue->id }}" @selected((string) old('venue_id', $prefillBooking?->venue_id ?? request('venue_id')) === (string) $venue->id)>{{ $venue->name }}</option>
                        @endforeach
                    </select>
                    @error('venue_id')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                </label>

                <label class="block text-xs font-bold text-slate-700">Nhóm vấn đề
                    <select name="category" class="mt-1.5 h-12 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                        <option value="service" @selected(old('category') === 'service')>Chất lượng dịch vụ</option>
                        <option value="booking" @selected(old('category', $prefillBooking ? 'booking' : null) === 'booking')>Đặt sân</option>
                        <option value="payment" @selected(old('category') === 'payment')>Thanh toán</option>
                        <option value="facility" @selected(old('category') === 'facility')>Cơ sở vật chất</option>
                        <option value="staff" @selected(old('category') === 'staff')>Nhân viên</option>
                        <option value="other" @selected(old('category') === 'other')>Vấn đề khác</option>
                    </select>
                    @error('category')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                </label>

                <label class="block text-xs font-bold text-slate-700">Tiêu đề
                    <input name="subject" value="{{ old('subject', $prefillBooking ? 'Khiếu nại đơn '.$prefillBooking->booking_code : '') }}" placeholder="Tóm tắt vấn đề cần hỗ trợ" class="mt-1.5 h-12 w-full rounded-xl border border-slate-300 px-4 text-sm focus:border-blue-600 focus:outline-none">
                    @error('subject')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                </label>

                <label class="block text-xs font-bold text-slate-700">Nội dung
                    <textarea name="message" rows="9" placeholder="Mô tả rõ thời gian, tình huống và mong muốn xử lý" class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-600 focus:outline-none">{{ old('message', $prefillMessage) }}</textarea>
                    @error('message')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                </label>

                <button type="submit" class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700"><span class="material-symbols-outlined text-lg">send</span>Gửi đến quản trị viên</button>
            </form>
        </section>

        <section>
            <div class="flex items-end justify-between border-b border-slate-200 pb-4">
                <div><h2 class="font-headline text-xl font-bold text-slate-900">Yêu cầu đã gửi</h2><p class="mt-1 text-xs text-slate-500">Theo dõi trạng thái và phản hồi từ quản trị viên.</p></div>
                <span class="text-xs font-bold text-slate-400">{{ $complaints->total() }} yêu cầu</span>
            </div>

            <div class="divide-y divide-slate-200">
                @forelse($complaints as $complaint)
                    @php
                        $status = match($complaint->status) {
                            'resolved' => ['Đã giải quyết', 'bg-emerald-100 text-emerald-700'],
                            'rejected' => ['Đã từ chối', 'bg-rose-100 text-rose-700'],
                            'in_review' => ['Đang xử lý', 'bg-amber-100 text-amber-700'],
                            default => ['Đã tiếp nhận', 'bg-blue-100 text-blue-700'],
                        };
                    @endphp
                    <article class="py-6">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div><p class="text-xs font-bold text-blue-600">#{{ $complaint->id }} · {{ $complaint->venue?->name }}</p><h3 class="mt-1 font-bold text-slate-900">{{ $complaint->subject }}</h3><p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $complaint->message }}</p></div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $status[1] }}">{{ $status[0] }}</span>
                        </div>
                        @if($complaint->response)
                            <div class="mt-4 border-l-4 border-blue-500 bg-blue-50 px-4 py-3 text-sm text-blue-900"><p class="text-xs font-bold">Phản hồi từ quản trị viên</p><p class="mt-1 whitespace-pre-line leading-6">{{ $complaint->response }}</p><p class="mt-2 text-[11px] text-blue-700">{{ $complaint->respondedBy?->name }} · {{ $complaint->responded_at?->format('d/m/Y H:i') }}</p></div>
                        @endif
                        @if($complaint->history->count() > 1)
                            <details class="mt-3 rounded-xl border border-slate-200 px-4 py-3">
                                <summary class="cursor-pointer text-xs font-bold text-slate-700">Lịch sử xử lý ({{ $complaint->history->count() }})</summary>
                                <ol class="mt-3 space-y-3">
                                    @foreach($complaint->history->reverse() as $entry)
                                        <li class="border-l-2 border-slate-200 pl-3 text-xs text-slate-600">
                                            <p class="font-semibold text-slate-800">{{ $entry->actor?->name ?? 'Tài khoản đã xóa' }} · {{ $entry->created_at->format('d/m/Y H:i') }}</p>
                                            <p>{{ ucfirst(str_replace('_', ' ', $entry->to_status)) }}</p>
                                            @if($entry->response)<p class="mt-1 whitespace-pre-line">{{ $entry->response }}</p>@endif
                                        </li>
                                    @endforeach
                                </ol>
                            </details>
                        @endif
                        <p class="mt-3 text-[11px] text-slate-400">Gửi lúc {{ $complaint->created_at->format('d/m/Y H:i') }}</p>
                    </article>
                @empty
                    <div class="py-16 text-center"><span class="material-symbols-outlined text-5xl text-slate-300">support_agent</span><p class="mt-3 text-sm font-semibold text-slate-600">Bạn chưa gửi yêu cầu hỗ trợ nào.</p></div>
                @endforelse
            </div>
            <div class="mt-4">{{ $complaints->links() }}</div>
        </section>
    </div>
</div>
@endsection
