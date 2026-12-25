@extends('layouts.main')

@php
    $seoTitle = $venue->name . ' | GoSport - Đặt sân cầu lông';
    $seoDescription = \Illuminate\Support\Str::limit(trim(strip_tags($venue->description ?: $venue->address ?: 'Đặt sân cầu lông tại ' . $venue->name . ' cùng GoSport.')), 200);
    $seoUrl = route('venues.show', ['slug' => $venue->slug]);
    $seoImage = $venue->featured_image
        ? url($venue->featured_image)
        : 'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?w=1200&h=630&fit=crop&auto=format&q=80';
@endphp

@section('title', $seoTitle)

@push('metadata')
    <meta name="description" content="{{ $seoDescription }}">
    <link rel="canonical" href="{{ $seoUrl }}">
    <meta name="robots" content="index, follow">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="GoSport">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:url" content="{{ $seoUrl }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:image:alt" content="Sân cầu lông {{ $venue->name }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
@endpush

@push('metadata')
    <link rel="canonical" href="{{ route('venues.show', $venue->slug) }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ route('venues.show', $venue->slug) }}">
    <meta property="og:title" content="{{ $venue->name }}">
    <meta property="og:description" content="{{ $venue->description ?: $venue->address }}">
    @if($venue->featured_image)
        <meta property="og:image" content="{{ url($venue->featured_image) }}">
    @endif
@endpush

@section('content')
@if(request()->boolean('slot_conflict'))
    <p role="alert" class="mx-auto max-w-7xl rounded border border-amber-300 bg-amber-50 p-4">Khung giờ không còn trống hoặc vừa có người đặt. Vui lòng chọn khung giờ khác.</p>
@endif
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8" x-data="bookingApp(@js($slotAvailabilityByCourt))">
    
    <!-- Venue Header & Info Card -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-md mb-8">
        <div class="flex flex-col lg:flex-row items-start justify-between gap-6">
            <!-- Left Info (Takes all available width) -->
            <div class="flex-1 min-w-0 pr-0 lg:pr-6">
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    @if($isClosedOnSelectedDate)
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                            <span>Đóng cửa ngày {{ \Carbon\Carbon::parse($selectedDate)->format('d/m') }}</span>
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>Giờ hoạt động ({{ substr($selectedOpeningTime, 0, 5) }} - {{ substr($selectedClosingTime, 0, 5) }})</span>
                        </span>
                    @endif
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">sports_tennis</span>
                        <span>{{ $courts->count() }} Sân Tiêu Chuẩn BWF</span>
                    </span>
                </div>

                <h1 class="font-headline font-extrabold text-2xl sm:text-3xl lg:text-4xl text-slate-900 tracking-tight leading-snug">
                    {{ $venue->name }}
                </h1>
                
                <p class="text-xs sm:text-sm text-slate-600 mt-2.5 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-blue-600 text-lg shrink-0">location_on</span>
                    <span>{{ $venue->address }}, {{ $venue->district }}, {{ $venue->city }}</span>
                </p>
                <p class="text-xs sm:text-sm text-slate-600 mt-1.5 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-emerald-600 text-base shrink-0">call</span>
                    <span>Hotline đặt sân: <strong class="text-slate-900 font-bold">{{ $venue->phone }}</strong></span>
                </p>
                <p class="text-xs sm:text-sm text-slate-600 mt-3 max-w-3xl leading-relaxed">
                    {{ $venue->description }}
                </p>
                @if($venue->amenities->isNotEmpty())
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach($venue->amenities as $amenity)
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700"><span class="material-symbols-outlined text-base text-blue-600">{{ $amenity->icon }}</span>{{ $amenity->name }}</span>
                        @endforeach
                    </div>
                @endif
                <div class="mt-5 flex flex-wrap gap-2">
                    @auth
                        <a href="{{ route('recurring-bookings.create', ['venue_id' => $venue->id]) }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-3 py-2 text-xs font-bold text-white hover:bg-blue-700"><span class="material-symbols-outlined text-lg">event_repeat</span>Đặt lịch định kỳ</a>
                        <a href="{{ route('support.index', ['venue_id' => $venue->id]) }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 hover:border-blue-300 hover:text-blue-700"><span class="material-symbols-outlined text-lg">support_agent</span>Liên hệ / khiếu nại</a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 hover:border-blue-300 hover:text-blue-700"><span class="material-symbols-outlined text-lg">support_agent</span>Đăng nhập để liên hệ</a>
                    @endauth
                </div>
            </div>

            <!-- Right Price Box (Clean fixed width on desktop) -->
            <div class="w-full lg:w-72 shrink-0 p-5 bg-gradient-to-br from-blue-50/90 via-indigo-50/40 to-slate-50 rounded-2xl border border-blue-100/80 shadow-sm flex flex-col justify-between">
                @auth
                    <form method="POST" action="{{ $isFavorite ? route('venues.favorite.destroy', $venue) : route('venues.favorite.store', $venue) }}" class="mb-4" novalidate>
                        @csrf
                        @if($isFavorite) @method('DELETE') @endif
                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-rose-200 bg-white px-3 py-2.5 text-xs font-bold text-rose-700 hover:bg-rose-50">
                            <span class="material-symbols-outlined text-lg" @if($isFavorite) style="font-variation-settings: 'FILL' 1" @endif>favorite</span>
                            {{ $isFavorite ? 'Bỏ khỏi sân yêu thích' : 'Lưu sân yêu thích' }}
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="mb-4 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-bold text-slate-700 hover:border-rose-200 hover:text-rose-700"><span class="material-symbols-outlined text-lg">favorite</span>Đăng nhập để lưu sân</a>
                @endauth
                <div class="flex items-center justify-between lg:justify-end gap-2 text-amber-500 mb-2">
                    <div class="flex items-center gap-1">
                        <span class="material-symbols-outlined text-lg">star</span>
                        @if($venueReviewsCount > 0)
                            <span class="font-bold text-slate-900 text-base">{{ number_format($venueRatingAverage, 1) }}</span>
                            <span class="text-xs text-slate-500">({{ $venueReviewsCount }} đánh giá)</span>
                        @else
                            <span class="text-xs font-semibold text-slate-500">Chưa có đánh giá</span>
                        @endif
                    </div>
                </div>
                <div class="text-left lg:text-right">
                    <span class="text-xs text-slate-500 font-medium block">Giá thuê cơ bản từ</span>
                    <div class="flex items-baseline justify-start lg:justify-end gap-1 mt-0.5">
                        <span class="text-2xl sm:text-3xl font-extrabold text-blue-600 font-headline tracking-tight">
                            {{ number_format($venue->pricingRules->min('price_per_hour') ?? 120000, 0, ',', '.') }}đ
                        </span>
                        <span class="text-xs text-slate-500 font-semibold">/giờ</span>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-blue-100 flex items-center justify-between text-xs">
                    <span class="text-slate-500 font-medium">Thanh toán:</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[11px]">
                        <span class="material-symbols-outlined text-xs">payments</span> Thanh toán tại sân
                    </span>
                </div>
            </div>
        </div>

        <!-- Venue Gallery Strip -->
        <div class="mt-6 pt-6 border-t border-slate-100">
            @php
                $gallery = is_array($venue->gallery) ? $venue->gallery : (is_string($venue->gallery) ? json_decode($venue->gallery, true) : []);
                if (empty($gallery) && !empty($venue->featured_image)) {
                    $gallery = [$venue->featured_image];
                }
            @endphp

            @if($gallery)
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach($gallery as $img)
                        <img onerror="this.onerror=null;this.src='{{ asset('images/venue-placeholder.svg') }}'" src="{{ $img }}" alt="Ảnh {{ $venue->name }}" loading="lazy" class="h-56 w-full rounded-2xl bg-slate-100 object-cover">
                    @endforeach
                </div>
            @else
                <p class="p-4 text-slate-500">Cụm sân chưa cập nhật hình ảnh.</p>
            @endif
        </div>
    </div>

    @if(filled($venue->house_rules))
        <section class="mb-8 border-y border-slate-200 bg-white px-6 py-6 sm:px-8">
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined mt-0.5 text-amber-600">gavel</span>
                <div><h2 class="font-headline text-lg font-bold text-slate-900">Nội quy cụm sân</h2><div class="mt-2 whitespace-pre-line text-sm leading-7 text-slate-600">{{ $venue->house_rules }}</div></div>
            </div>
        </section>
    @endif

    <!-- Approved Venue Reviews -->
    <section id="venue-reviews" class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-md mb-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-amber-600">Đánh giá khách hàng</span>
                <h2 class="text-xl sm:text-2xl font-bold text-slate-900 font-headline mt-0.5">Trải nghiệm tại {{ $venue->name }}</h2>
                <p class="text-xs text-slate-500 mt-1">Chỉ hiển thị đánh giá đã được hệ thống duyệt.</p>
            </div>
            @if($venueReviewsCount > 0)
                <div class="inline-flex items-center gap-2 rounded-xl bg-amber-50 px-3 py-2 text-sm font-bold text-amber-800">
                    <span class="material-symbols-outlined text-base">star</span>
                    {{ number_format($venueRatingAverage, 1) }}/5 · {{ $venueReviewsCount }} đánh giá
                </div>
            @endif
        </div>

        @if($approvedReviews->isNotEmpty())
            <div class="mt-6 grid gap-4 md:grid-cols-2">
                @foreach($approvedReviews as $review)
                    <article class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-bold text-slate-900">{{ $review->user?->name ?? 'Khách hàng' }}</p>
                                <p class="mt-1 text-[11px] text-slate-500">{{ $review->created_at?->format('d/m/Y') }}</p>
                            </div>
                            <span class="whitespace-nowrap text-amber-500" aria-label="{{ $review->rating }} trên 5 sao">
                                {{ str_repeat('★', (int) $review->rating) }}{{ str_repeat('☆', 5 - (int) $review->rating) }}
                            </span>
                        </div>
                        <p class="mt-3 text-sm leading-relaxed text-slate-700">{{ $review->comment }}</p>
                        @if($review->reply)
                            <div class="mt-4 rounded-xl border-l-4 border-blue-500 bg-blue-50 px-3 py-2 text-xs text-blue-900">
                                <span class="font-bold">Phản hồi từ cụm sân:</span> {{ $review->reply->reply_text }}
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @else
            <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-sm text-slate-500">
                Cụm sân chưa có đánh giá nào được duyệt.
            </div>
        @endif
    </section>

    <!-- Booking Form & Visual Slot Selection -->
    <form method="POST" action="{{ route('booking.submit') }}" id="booking-form" novalidate>
        @csrf
        <input type="hidden" name="venue_id" value="{{ $venue->id }}">
        <input type="hidden" name="booking_date" :value="selectedDate">

        <!-- Hidden input fields for selected slots -->
        <template x-for="(slot, index) in selectedSlots" :key="slot.court_id + '_' + slot.start_time">
            <div>
                <input type="hidden" :name="'slots[' + index + '][court_id]'" :value="slot.court_id">
                <input type="hidden" :name="'slots[' + index + '][start_time]'" :value="slot.start_time">
                <input type="hidden" :name="'slots[' + index + '][end_time]'" :value="slot.end_time">
            </div>
        </template>

        <!-- Step 1: Select Date -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-md mb-8">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Bước 1</span>
                    <h2 class="text-xl sm:text-2xl font-bold text-slate-900 font-headline mt-0.5">Chọn Ngày Thi Đấu</h2>
                    <p class="text-xs text-slate-500 mt-1">Chọn ngày bạn muốn thi đấu để xem biểu giá và các khung giờ còn trống.</p>
                    <p class="mt-1 text-xs font-semibold text-blue-700">
                        Đặt tối thiểu {{ max((int) ($venue->slot_duration_minutes ?? 60), (int) ($venue->minimum_booking_minutes ?? $venue->slot_duration_minutes ?? 60)) }} phút mỗi sân.
                        @if($venue->maximum_advance_days !== null) Chỉ nhận đặt trước tối đa {{ (int) $venue->maximum_advance_days }} ngày.@endif
                    </p>
                    @if($dateLimitReached)
                        <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800" role="status">
                            Ngày bạn chọn vượt giới hạn đặt trước. Đang hiển thị ngày xa nhất có thể đặt: {{ \Carbon\Carbon::parse($maximumBookingDate)->format('d/m/Y') }}.
                        </p>
                    @endif
                </div>

                <!-- Custom Date Picker Input -->
                <div class="flex items-center gap-2 bg-slate-50 p-2 rounded-xl border border-slate-200">
                    <span class="material-symbols-outlined text-slate-500 text-lg">calendar_today</span>
                    <span class="text-xs font-semibold text-slate-600">Ngày khác:</span>
                    <input type="date" x-model="selectedDate" @change="changeDate()" max="{{ $maximumBookingDate ?? '' }}" class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-800 focus:outline-none focus:border-blue-600">
                    @error('booking_date')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <!-- Quick Date Chips (7 days) -->
            <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-3">
                @php
                    $startDate = \Carbon\Carbon::today();
                @endphp
                @for($i = 0; $i < 7; $i++)
                    @php
                        $d = $startDate->copy()->addDays($i);
                        $dStr = $d->toDateString();
                        $dayLabel = $i === 0 ? 'Hôm nay' : ($i === 1 ? 'Ngày mai' : ($d->isWeekend() ? 'Cuối tuần' : 'Thứ ' . ($d->dayOfWeek + 1)));
                        $isSelected = ($selectedDate === $dStr);
                        $isWithinAdvanceLimit = $maximumBookingDate === null || $dStr <= $maximumBookingDate;
                    @endphp
                    <button type="button" @if($isWithinAdvanceLimit) @click="setDate('{{ $dStr }}')" @else disabled @endif
                        class="p-3.5 rounded-2xl border text-center transition-all duration-150 flex flex-col items-center justify-center cursor-pointer
                            {{ ! $isWithinAdvanceLimit ? 'bg-slate-100 border-slate-200 text-slate-300 cursor-not-allowed opacity-60' : ($isSelected
                                ? 'bg-blue-600 text-white shadow-md shadow-blue-500/25 border-blue-600 font-bold ring-2 ring-blue-300' 
                                : 'bg-white hover:bg-slate-50 border-slate-200 text-slate-700 shadow-xs hover:border-slate-300') }}">
                        <span class="text-[11px] font-semibold {{ $isSelected ? 'text-blue-100' : 'text-slate-500' }}">{{ $dayLabel }}</span>
                        <span class="text-xl font-extrabold font-headline my-0.5 {{ $isSelected ? 'text-white' : 'text-slate-900' }}">{{ $d->format('d') }}</span>
                        <span class="text-[10px] {{ $isSelected ? 'text-blue-100' : 'text-slate-400' }}">Tháng {{ $d->format('m') }}</span>
                    </button>
                @endfor
            </div>
        </div>

        <!-- Step 2: Select Court & Visual Time Slots -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-md mb-8">
            <div class="flex flex-col xl:flex-row items-start xl:items-center justify-between gap-4 mb-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Bước 2</span>
                    <h2 class="text-xl sm:text-2xl font-bold text-slate-900 font-headline mt-0.5">Chọn Khung Giờ &amp; Sân Thi Đấu</h2>
                    <p class="text-xs text-slate-500 mt-1">Bấm vào ô giờ để chọn sân. Với ô đã đặt hoặc đang giữ, bấm để xem sân và giờ thay thế.</p>
                </div>

                <div class="w-full sm:w-auto sm:min-w-64">
                    <label for="time-slot-filter" class="mb-1.5 block text-xs font-bold text-slate-700">Lọc sân trống theo khung giờ</label>
                    <select id="time-slot-filter" x-model="selectedTimeSlot" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold text-slate-800 focus:border-blue-600 focus:outline-none">
                        <option value="all">Tất cả khung giờ</option>
                        @foreach($timeFilters as $timeFilter)
                            <option value="{{ $timeFilter['start_time'] }}" :hidden="isPastTime('{{ $timeFilter['start_time'] }}')" :disabled="isPastTime('{{ $timeFilter['start_time'] }}')">{{ $timeFilter['display_time'] }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[11px] text-slate-500">Chỉ hiện các sân còn trống trong giờ đã chọn.</p>
                    <p x-cloak x-show="selectedTimeSlot !== 'all'" class="mt-1 text-[11px] font-semibold text-emerald-700" x-text="filteredCourtCount + ' sân còn trống trong khung giờ này.'"></p>
                </div>

                <!-- Legend -->
                <div class="flex flex-wrap items-center gap-3 text-xs font-semibold bg-slate-50 px-4 py-2.5 rounded-2xl border border-slate-200/70">
                    <div class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded-md bg-white border-2 border-emerald-500 shadow-xs"></span>
                        <span class="text-slate-700">Còn trống</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded-md bg-amber-400 border border-amber-500 shadow-xs"></span>
                        <span class="text-amber-900">Giờ vàng (Peak)</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded-md bg-blue-600 border border-blue-600 shadow-xs"></span>
                        <span class="text-blue-700 font-bold">Đang chọn</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded-md bg-slate-200 border border-slate-300"></span>
                        <span class="text-slate-500">Đã đặt</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded-md bg-amber-100 border border-amber-400"></span>
                        <span class="text-amber-700">Đang giữ, chờ thanh toán (3 phút)</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded-md bg-orange-100 border border-orange-400"></span>
                        <span class="text-orange-700">Bảo trì</span>
                    </div>
                </div>
            </div>

            <section x-cloak x-show="suggestionOpen" x-ref="suggestionPanel" aria-live="polite"
                class="mb-5 rounded-2xl border border-blue-200 bg-blue-50 p-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-bold text-blue-950">Gợi ý sân và khung giờ tương đương</h3>
                        <p class="mt-1 text-sm text-slate-600">Ưu tiên cùng giờ, cùng loại sân trong phạm vi gần. Các giờ khác nằm trong khoảng ±2 giờ.</p>
                    </div>
                    <button type="button" @click="suggestionOpen = false" class="text-sm font-semibold text-blue-700">Đóng</button>
                </div>
                <p x-show="suggestionLoading" class="mt-3 text-sm">Đang tìm sân còn trống…</p>
                <p x-show="suggestionError" x-text="suggestionError" class="mt-3 text-sm text-rose-700"></p>
                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    <template x-for="option in suggestions" :key="option.url">
                        <a :href="option.url" class="rounded-xl border border-blue-200 bg-white p-3 text-sm hover:border-blue-500">
                            <span class="block font-bold text-slate-900" x-text="option.court_name + ' · ' + option.venue_name"></span>
                            <span class="mt-1 block text-slate-600" x-text="option.display_time + ' · ' + Number(option.price).toLocaleString('vi-VN') + 'đ'"></span>
                            <span class="mt-1 block text-xs text-blue-700" x-text="option.distance_km === 0 ? 'Cùng cụm sân' : (option.distance_km === null ? 'Cùng khu vực' : 'Cách khoảng ' + option.distance_km + ' km')"></span>
                            <span class="mt-2 block font-semibold text-blue-700">Đến sân này →</span>
                        </a>
                    </template>
                </div>
                <p x-show="!suggestionLoading && !suggestionError && suggestions.length === 0" class="mt-3 text-sm text-slate-600">Chưa tìm thấy sân phù hợp. Vui lòng thử ngày khác.</p>
            </section>

            @if(request()->filled('suggest_court') && request()->filled('suggest_start'))
                @if(count($initialSelection))
                    <p role="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
                        Đã chọn {{ $initialSelection[0]['court_name'] }} · {{ $initialSelection[0]['display_time'] }}. Bạn có thể tiếp tục đặt sân.
                    </p>
                @else
                    <p role="status" class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                        Khung giờ gợi ý không còn trống hoặc không hợp lệ. Vui lòng chọn khung giờ khác.
                    </p>
                @endif
            @endif

            <!-- Court Slots Grid by Court -->
            <div class="space-y-6">
                @forelse($courts as $court)
                    @php
                        $slots = $courtSlotsData[$court->id] ?? collect();
                    @endphp
                    <div id="court-{{ $court->id }}" x-show="courtHasAvailableSlot({{ $court->id }})" x-cloak
                        :class="selectedSlots.some(slot => Number(slot.court_id) === {{ $court->id }}) ? 'ring-2 ring-blue-400' : ''"
                        class="scroll-mt-24 p-5 sm:p-6 rounded-2xl bg-slate-50/70 border border-slate-200/80">
                        <!-- Court Title Bar -->
                        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-200/60">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-blue-600 text-white font-bold text-sm flex items-center justify-center shadow-sm">
                                    {{ $court->court_number }}
                                </div>
                                <div>
                                    <h4 class="font-bold text-slate-900 text-sm sm:text-base">{{ $court->name }}</h4>
                                    <span class="text-xs text-slate-500 font-medium">{{ $court->surface_type }}</span>
                                </div>
                            </div>
                            <span class="text-xs font-semibold text-emerald-700 bg-emerald-100/80 px-3 py-1 rounded-full border border-emerald-200 flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span>Sẵn sàng đón khách</span>
                            </span>
                        </div>

                        <!-- Slots Grid -->
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8 gap-2.5">
                            @foreach($slots as $slot)
                                @continue($slot['status'] === 'past')
                                @php
                                    $isUnavailable = !$slot['is_available'];
                                    $isPeak = $slot['is_peak'];
                                @endphp
                                <button type="button"
                                    data-slot-button
                                    data-court-id="{{ $court->id }}"
                                    data-start-time="{{ $slot['start_time'] }}"
                                    x-show="slotStatus({{ $court->id }}, '{{ $slot['start_time'] }}') !== 'past' && (selectedTimeSlot === 'all' || selectedTimeSlot === '{{ $slot['start_time'] }}')"
                                    :disabled="slotStatus({{ $court->id }}, '{{ $slot['start_time'] }}') === 'past'"
                                    @click="handleSlot({{ $court->id }}, {{ \Illuminate\Support\Js::from($court->name) }}, '{{ $slot['start_time'] }}', '{{ $slot['end_time'] }}', '{{ $slot['display_time'] }}', {{ $slot['price'] }})"
                                    :class="isSlotSelected({{ $court->id }}, '{{ $slot['start_time'] }}') 
                                        ? '!bg-blue-600 !text-white !border-blue-600 !shadow-lg shadow-blue-500/25 ring-2 ring-blue-400 font-bold scale-[1.02]' 
                                        : !isSlotAvailable({{ $court->id }}, '{{ $slot['start_time'] }}')
                                            ? unavailableSlotClass({{ $court->id }}, '{{ $slot['start_time'] }}')
                                            : {{ $isPeak ? "'bg-yellow-100 border-yellow-400 text-yellow-950 hover:bg-yellow-200 hover:border-yellow-500 shadow-sm'" : "'bg-white border-slate-200 text-slate-800 hover:border-emerald-500 hover:bg-emerald-50/30 shadow-xs'" }}
                                        "
                                    class="relative flex flex-col items-center justify-center py-2.5 px-2 rounded-xl border text-center transition-all duration-150 select-none cursor-pointer">
                                    
                                    @if($isPeak && !$isUnavailable)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-yellow-500 text-yellow-950 text-[9px] font-extrabold uppercase leading-none tracking-wider mb-1">
                                            Peak
                                        </span>
                                    @endif

                                    <span class="text-xs font-bold tracking-tight" :class="isSlotAvailable({{ $court->id }}, '{{ $slot['start_time'] }}') ? '' : 'line-through'">
                                        {{ $slot['display_time'] }}
                                    </span>
                                    
                                    <span class="text-[11px] font-semibold mt-0.5 text-slate-500"
                                          :class="isSlotSelected({{ $court->id }}, '{{ $slot['start_time'] }}') ? '!text-blue-100' : (!isSlotAvailable({{ $court->id }}, '{{ $slot['start_time'] }}') ? '!text-slate-400' : {{ $isPeak ? "'!text-yellow-800'" : "''" }})"
                                          x-text="slotLabel({{ $court->id }}, '{{ $slot['start_time'] }}', '{{ number_format($slot['price'], 0, ',', '.') }}đ')">
                                        {{ $isUnavailable ? ($slot['status'] === 'past' ? 'Đã qua' : ($slot['status'] === 'maintenance' ? 'Bảo trì' : ($slot['status'] === 'held' ? 'Tạm giữ' : 'Đã đặt'))) : number_format($slot['price'], 0, ',', '.') . 'đ' }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="text-center py-12 bg-white rounded-3xl border border-dashed border-slate-300 p-8">
                        <span class="material-symbols-outlined text-5xl text-slate-300 mb-2">sports_tennis</span>
                        <h4 class="text-base font-bold text-slate-700">Cụm sân chưa có sân con nào đang mở</h4>
                        <p class="text-xs text-slate-400 mt-1 max-w-md mx-auto">Vui lòng chọn cơ sở khác hoặc liên hệ hotline để được hỗ trợ.</p>
                        <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 mt-4 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-md transition">
                            <span class="material-symbols-outlined text-sm">travel_explore</span>
                            <span>Khám phá cụm sân khác</span>
                        </a>
                    </div>
                @endforelse
            </div>
            @error('slots')<p class="mt-3 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            <p x-cloak x-show="selectionError" x-text="selectionError" class="mt-3 text-xs font-semibold text-rose-600"></p>
            <div x-cloak x-show="selectedTimeSlot !== 'all' && filteredCourtCount === 0" class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-6 text-center">
                <span class="material-symbols-outlined text-3xl text-amber-500">event_busy</span>
                <p class="mt-2 text-sm font-bold text-amber-900">Không có sân trống trong khung giờ này.</p>
                <p class="mt-1 text-xs text-amber-800">Hãy chọn khung giờ khác hoặc đổi ngày thi đấu.</p>
            </div>
        </div>

        <!-- Step 3: Notes & Confirm Bar -->
        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-md mb-8" x-show="selectedSlots.length > 0" x-transition>
            <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Bước 3</span>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 font-headline mt-0.5 mb-3">Ghi Chú Đặt Sân</h2>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Ghi chú thêm cho sân (không bắt buộc):</label>
                <input type="text" name="notes" placeholder="Ví dụ: Đặt thêm 2 ống cầu Ba Sao, mượn 2 vợt tập..." class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-blue-600 focus:bg-white transition">
                @error('notes')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
            </div>

            @if($products->isNotEmpty())
                <div class="mt-5 rounded-2xl border border-emerald-100 bg-emerald-50/50 p-5">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <label class="block text-xs font-bold uppercase text-emerald-900">Thuê thêm dịch vụ</label>
                            <p class="mt-1 text-[11px] text-emerald-700">Vợt, bóng, nước và dịch vụ khác sẽ được cộng vào tổng tiền đơn.</p>
                        </div>
                        <span class="text-xs font-bold text-emerald-700">Tạm tính: <span x-text="formatMoney(serviceTotal)"></span></span>
                    </div>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach($products as $product)
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-100 bg-white p-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-slate-800">{{ $product->name }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500">{{ number_format((float) $product->selling_price, 0, ',', '.') }}đ · Còn {{ $product->stock_quantity }}</p>
                                </div>
                                <input
                                    type="number"
                                    name="services[{{ $product->id }}]"
                                    min="0"
                                    max="20"
                                    value="{{ old('services.'.$product->id, 0) }}"
                                    x-model.number="serviceQuantities['{{ $product->id }}']"
                                    @disabled((int) $product->stock_quantity < 1)
                                    class="h-10 w-20 rounded-lg border border-slate-200 bg-white px-2 text-center text-sm font-bold text-slate-800 focus:border-emerald-500 focus:outline-none disabled:bg-slate-100 disabled:text-slate-400"
                                >
                            </div>
                        @endforeach
                    </div>
                    @error('services')<p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    @foreach($products as $product)
                        @error('services.'.$product->id)<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    @endforeach
                </div>
            @endif

            <div class="mt-4">
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Chọn voucher của bạn</label>
                <select name="voucher_code" x-model="selectedVoucherCode" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm font-semibold text-slate-700 focus:outline-none focus:border-blue-600 transition">
                    <option value="">Không sử dụng voucher</option>
                    @forelse($savedVouchers as $voucher)
                        <option value="{{ $voucher->code }}" @selected(old('voucher_code') === $voucher->code)>
                            {{ $voucher->code }} - {{ $voucher->title }} - Giảm {{ number_format((float) $voucher->discount_value, 0, ',', '.') }}{{ $voucher->discount_type === 'percent' ? '%' : 'đ' }}
                        </option>
                    @empty
                        <option value="" disabled>Bạn chưa có voucher đã lưu</option>
                    @endforelse
                </select>
                @error('voucher_code')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                <p class="mt-2 text-[11px] text-slate-500">Chỉ hiển thị voucher bạn đã lưu, còn hạn và chưa sử dụng. Hệ thống vẫn kiểm tra lại điều kiện khi đặt sân.</p>
                <div x-cloak x-show="selectedVoucher" class="mt-3 rounded-xl border border-emerald-200 bg-white p-4 text-xs">
                    <div class="flex justify-between gap-3 text-slate-600">
                        <span>Giá trước khi giảm</span>
                        <span class="font-semibold" x-text="formatMoney(totalPrice)"></span>
                    </div>
                    <div class="mt-2 flex justify-between gap-3 text-emerald-700">
                        <span>Voucher <span class="font-semibold" x-text="selectedVoucher ? selectedVoucher.title : ''"></span></span>
                        <span class="font-bold" x-text="'-' + formatMoney(voucherDiscountAmount)"></span>
                    </div>
                    <p x-show="!voucherEligible" class="mt-2 text-rose-600" x-text="voucherMinimumMessage"></p>
                    <div class="mt-3 flex justify-between gap-3 border-t border-slate-100 pt-3 text-sm font-extrabold text-slate-900">
                        <span>Tổng sau voucher</span>
                        <span class="text-blue-700" x-text="formatMoney(discountedTotalPrice)"></span>
                    </div>
                </div>
            </div>

        </div>

        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-md mb-8">
            <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Bước 4</span>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 font-headline mt-0.5 mb-3">Chọn mức thanh toán</h2>
            <p class="mb-4 text-xs text-slate-500">Mức cọc mặc định {{ rtrim(rtrim(number_format((float) config('booking.deposit_percentage', 30), 2, '.', ''), '0'), '.') }}% tổng tiền sau giảm giá. Số dư thanh toán trước khi chơi hoặc tại quầy.</p>
            <div class="grid gap-3 sm:grid-cols-2 mb-5">
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 border-slate-200 p-4 transition hover:border-blue-400 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                    <input type="radio" name="payment_mode" value="deposit" x-model="paymentMode" @checked(old('payment_mode', 'deposit') === 'deposit') class="mt-1 accent-blue-600">
                    <span><strong class="block text-sm text-slate-800">Đặt cọc {{ rtrim(rtrim(number_format((float) config('booking.deposit_percentage', 30), 2, '.', ''), '0'), '.') }}%</strong><span class="text-xs text-slate-500">Thanh toán <span x-text="formatMoney(depositDue)"></span> ngay, còn <span x-text="formatMoney(balanceDue)"></span></span></span>
                </label>
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 border-slate-200 p-4 transition hover:border-blue-400 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                    <input type="radio" name="payment_mode" value="full" x-model="paymentMode" @checked(old('payment_mode') === 'full') class="mt-1 accent-blue-600">
                    <span><strong class="block text-sm text-slate-800">Thanh toán đủ</strong><span class="text-xs text-slate-500">Thanh toán toàn bộ tiền sân</span></span>
                </label>
            </div>
            @error('payment_mode')<p class="mb-3 text-xs text-rose-600">{{ $message }}</p>@enderror
            <h3 class="mb-3 text-sm font-bold text-slate-800">Phương thức thanh toán khoản đến hạn</h3>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 border-slate-200 p-4 transition hover:border-blue-400 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                    <input type="radio" name="payment_method" value="wallet" @checked(old('payment_method', 'vnpay') === 'wallet') class="mt-1 accent-blue-600">
                    <span><strong class="block text-sm text-slate-800">Ví GoSport</strong><span class="text-xs text-slate-500">Trừ đúng khoản đến hạn</span></span>
                </label>
                @if($paymentGateways['vnpay'] ?? true)<label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 border-slate-200 p-4 transition hover:border-blue-400 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                    <input type="radio" name="payment_method" value="vnpay" @checked(old('payment_method', 'vnpay') === 'vnpay') class="mt-1 accent-blue-600">
                    <span><strong class="block text-sm text-slate-800">VNPay</strong><span class="text-xs text-slate-500">Thanh toán trực tuyến khoản đến hạn</span></span>
                </label>@endif
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 border-slate-200 p-4 transition hover:border-blue-400 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50">
                    <input type="radio" name="payment_method" value="cash" :disabled="paymentMode === 'deposit'" @checked(old('payment_method') === 'cash') class="mt-1 accent-blue-600 disabled:opacity-40">
                    <span><strong class="block text-sm text-slate-800">Tiền mặt</strong><span class="text-xs text-slate-500">Thanh toán tại quầy</span></span>
                </label>
            </div>
            <p x-show="paymentMode === 'deposit'" class="mt-2 text-xs text-slate-500">Thanh toán tiền mặt chỉ dùng khi chọn thanh toán đủ.</p>
            @error('payment_method')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>

        <!-- Sticky Bottom Booking Summary Bar -->
        <div class="sticky bottom-4 z-40 bg-white/95 backdrop-blur-md border border-slate-200/90 shadow-2xl py-4 px-6 rounded-2xl max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-4" x-show="selectedSlots.length > 0" x-transition>
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Tóm tắt đặt sân:</span>
                <div class="flex items-center gap-2 mt-0.5">
                    <span class="font-bold text-slate-900 text-sm sm:text-base">
                        Đã chọn <span class="text-blue-600 font-extrabold" x-text="selectedSlots.length"></span> khung giờ ngày <span class="text-slate-800" x-text="formatDate(selectedDate)"></span>
                    </span>
                </div>
                <p x-show="!minimumDurationMet" class="mt-1 text-xs font-semibold text-amber-700" role="status">
                    Chọn thêm khung giờ liền kề trên từng sân để đạt tối thiểu {{ max((int) ($venue->slot_duration_minutes ?? 60), (int) ($venue->minimum_booking_minutes ?? $venue->slot_duration_minutes ?? 60)) }} phút.
                </p>
                <div class="flex flex-wrap gap-1.5 mt-1.5">
                    <template x-for="slot in selectedSlots" :key="slot.court_id + '_' + slot.start_time">
                        <span class="px-2.5 py-1 bg-blue-50 text-blue-700 text-xs font-semibold rounded-lg border border-blue-200 flex items-center gap-1.5">
                            <span class="font-bold" x-text="slot.court_name"></span>
                            <span class="text-blue-400">•</span>
                            <span x-text="slot.display_time"></span>
                            <button type="button" @click="toggleSlot(slot.court_id, slot.court_name, slot.start_time, slot.end_time, slot.display_time, slot.price)" class="text-blue-400 hover:text-red-500 font-bold ml-1 text-sm leading-none">&times;</button>
                        </span>
                    </template>
                </div>
            </div>

            <div class="flex items-center gap-5 w-full sm:w-auto justify-between sm:justify-end">
                <div class="text-right">
                    <span class="text-xs text-slate-500 block font-medium" x-text="selectedVoucher ? 'Tổng sau voucher' : 'Tổng tiền'"></span>
                    <span class="text-2xl sm:text-3xl font-extrabold text-blue-600 font-headline" x-text="formatMoney(discountedTotalPrice)"></span>
                    <span x-show="selectedVoucher" class="block text-[11px] text-slate-400 line-through" x-text="'Trước giảm: ' + formatMoney(totalPrice)"></span>
                    <span x-show="selectedVoucher && voucherEligible" class="block text-[11px] font-semibold text-emerald-700" x-text="'Voucher giảm: ' + formatMoney(voucherDiscountAmount)"></span>
                    <span x-show="selectedVoucher && !voucherEligible" class="block text-[11px] font-semibold text-rose-600">Chưa đủ điều kiện áp dụng voucher</span>
                    <span class="block text-xs font-semibold text-emerald-700">Trả ngay: <span x-text="formatMoney(dueNow)"></span></span>
                </div>

                @auth
                    <button type="submit" :disabled="!canSubmit" :class="canSubmit ? 'bg-emerald-600 hover:bg-emerald-700 cursor-pointer' : 'bg-slate-400 cursor-not-allowed opacity-70'" class="py-3.5 px-7 text-white font-bold text-sm rounded-xl shadow-lg transition transform active:scale-98 flex items-center gap-2 shrink-0">
                        <span x-text="paymentMode === 'deposit' ? 'Xác Nhận Đặt Cọc' : 'Thanh Toán Đủ & Đặt Sân'"></span>
                        <span class="material-symbols-outlined text-lg">check_circle</span>
                    </button>
                @else
                    <a href="{{ route('login') }}" class="py-3.5 px-7 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-blue-500/25 transition transform active:scale-98 flex items-center gap-2 shrink-0">
                        <span>Đăng Nhập Để Đặt Sân</span>
                        <span class="material-symbols-outlined text-lg">arrow_forward</span>
                    </a>
                @endauth
            </div>
        </div>
    </form>

    <!-- Policies Card -->
    <div class="bg-blue-50/50 rounded-3xl p-6 sm:p-8 border border-blue-100 mt-8">
        <div class="flex items-start gap-4">
            <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                <span class="material-symbols-outlined text-xl">shield</span>
            </div>
            <div>
                <h3 class="font-bold text-slate-900 text-base">Chính Sách Đặt Sân GoSport</h3>
                <ul class="mt-2 space-y-1.5 text-xs text-slate-600 leading-relaxed list-disc list-inside">
                    <li><strong>Đặt cọc:</strong> Mặc định thanh toán trước {{ rtrim(rtrim(number_format((float) config('booking.deposit_percentage', 30), 2, '.', ''), '0'), '.') }}% để giữ sân; phần còn lại thanh toán qua VNPay hoặc tại quầy.</li>
                    <li><strong>Xác nhận đơn:</strong> Thanh toán bằng Ví GoSport được xác nhận ngay; thanh toán VNPay được xác nhận sau khi cổng thanh toán phản hồi thành công.</li>
                    <li><strong>Khóa slot chống trùng:</strong> Hệ thống tự động khóa khung giờ trong giao dịch đảm bảo không ai có thể đặt trùng sân của bạn.</li>
                    <li>
                        <strong>Hủy và hoàn tiền:</strong>
                        @if ($venue->cancellationPolicies->isNotEmpty())
                            Theo các mốc của chủ sân
                            @foreach ($venue->cancellationPolicies->sortByDesc('min_hours_before_start') as $policy)
                                Hủy trước ít nhất {{ $policy->min_hours_before_start }} giờ được hoàn {{ (float) $policy->refund_percentage }}%{{ $loop->last ? '.' : ';' }}
                            @endforeach
                            Dưới mốc thấp nhất không được hoàn tiền.
                        @else
                            Hủy trước ít nhất {{ (int) ($venue->cancellation_cutoff_hours ?? $defaultCancellationCutoffHours) }} giờ được hoàn {{ (float) ($venue->cancellation_refund_percentage ?? $defaultCancellationRefundPercentage) }}%. Dưới mốc này không được hoàn tiền.
                        @endif
                        Tiền hoàn tự động vào Ví GoSport. Từ giờ bắt đầu, đơn không thể hủy.
                    </li>
                </ul>
            </div>
        </div>
    </div>

</div>

<script>
function bookingApp(slotAvailabilityByCourt) {
    return {
        selectedDate: '{{ $selectedDate }}',
        selectedTimeSlot: '{{ $selectedTimeSlot }}',
        selectedSlots: @js($initialSelection),
        suggestions: [],
        suggestionOpen: false,
        suggestionLoading: false,
        suggestionError: '',
        suggestionRequest: 0,
        slotAvailabilityByCourt,
        refreshTimer: null,
        selectionError: '',
        slotDurationMinutes: @json((int) ($venue->slot_duration_minutes ?? 60)),
        minimumBookingMinutes: @json(max((int) ($venue->slot_duration_minutes ?? 60), (int) ($venue->minimum_booking_minutes ?? $venue->slot_duration_minutes ?? 60))),
        maxDurationHours: @json((float) config('booking.max_duration_hours', 4)),
        serviceQuantities: @json($products->mapWithKeys(fn ($product) => [(string) $product->id => (int) old('services.'.$product->id, 0)])->all()),
        servicePrices: @json($products->mapWithKeys(fn ($product) => [(string) $product->id => (float) $product->selling_price])->all()),
        selectedVoucherCode: @js(old('voucher_code', '')),
        savedVouchers: @js($savedVouchers->map(fn ($voucher) => [
            'code' => $voucher->code,
            'title' => $voucher->title,
            'discount_type' => $voucher->discount_type,
            'discount_value' => (float) $voucher->discount_value,
            'min_order_amount' => (float) $voucher->min_order_amount,
            'max_discount_amount' => (float) $voucher->max_discount_amount,
        ])->values()),
        paymentMode: @json(old('payment_mode', 'deposit')),
        depositPercentage: @json((float) config('booking.deposit_percentage', 30)),

        get minimumDurationMet() {
            if (this.selectedSlots.length === 0) return true;
            const slotsPerCourt = {};
            this.selectedSlots.forEach(slot => {
                slotsPerCourt[slot.court_id] = (slotsPerCourt[slot.court_id] || 0) + 1;
            });
            return Object.values(slotsPerCourt).every(count => count * this.slotDurationMinutes >= this.minimumBookingMinutes);
        },

        get canSubmit() {
            return this.selectedSlots.length > 0 && this.minimumDurationMet;
        },

        init() {
            const initial = this.selectedSlots[0];
            if (initial) {
                this.$nextTick(() => {
                    const court = document.getElementById('court-' + initial.court_id);
                    court?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            }
            this.refreshAvailability();
            const params = new URLSearchParams(window.location.search);
            const conflictCourt = params.get('conflict_court');
            const conflictStart = params.get('conflict_start');
            if (/^\d+$/.test(conflictCourt || '') && conflictStart) {
                this.suggestAlternatives(conflictCourt, conflictStart);
            }
            this.refreshTimer = window.setInterval(() => this.refreshAvailability(), 30000);
        },

        async refreshAvailability() {
            const courtIds = Object.keys(this.slotAvailabilityByCourt);
            await Promise.all(courtIds.map(async courtId => {
                try {
                    const url = `{{ url('/api/courts') }}/${courtId}/slots?date=${encodeURIComponent(this.selectedDate)}`;
                    const response = await fetch(url, { credentials: 'omit', headers: { 'Accept': 'application/json' } });
                    if (!response.ok) return;
                    const payload = await response.json();
                    const refreshed = new Map(payload.slots.map(slot => [slot.start_time, slot]));
                    this.slotAvailabilityByCourt[courtId] = (this.slotAvailabilityByCourt[courtId] || []).map(slot => {
                        const current = refreshed.get(slot.start_time);
                        return current ? {
                            ...slot,
                            end_time: current.end_time,
                            display_time: current.display_time,
                            price: Number(current.price),
                            status: current.status,
                            is_available: current.is_available
                        } : slot;
                    });
                } catch (error) {
                    // Keep the last known slot state if a temporary network error occurs.
                }
            }));

            if (this.selectedTimeSlot !== 'all' && this.isPastTime(this.selectedTimeSlot)) {
                this.selectedTimeSlot = 'all';
            }
            const availability = this.slotAvailabilityByCourt;
            this.selectedSlots = this.selectedSlots.filter(selected =>
                this.isSlotAvailable(selected.court_id, selected.start_time)
            );
            this.$nextTick(() => {
                document.querySelectorAll('[data-slot-button]').forEach(button => {
                    const courtId = Number(button.dataset.courtId);
                    const startTime = button.dataset.startTime;
                    const state = (availability[courtId] || []).find(slot => slot.start_time === startTime);
                    if (state?.status === 'past') button.dataset.slotStatus = 'past';
                    else if (state?.status === 'maintenance') button.dataset.slotStatus = 'maintenance';
                    else if (state?.status === 'held') button.dataset.slotStatus = 'held';
                    else if (state?.status === 'booked') button.dataset.slotStatus = 'booked';
                });
            });
        },

        isPastTime(startTime) {
            const slots = Object.values(this.slotAvailabilityByCourt).flat().filter(slot => slot.start_time === startTime);
            return slots.length > 0 && slots.every(slot => slot.status === 'past');
        },

        slotStatus(courtId, startTime) {
            return (this.slotAvailabilityByCourt[courtId] || []).find(slot => slot.start_time === startTime)?.status;
        },

        handleSlot(courtId, courtName, startTime, endTime, displayTime, price) {
            if (!this.isSlotAvailable(courtId, startTime)) {
                this.suggestAlternatives(courtId, startTime);
                return;
            }
            this.suggestionOpen = false;
            this.toggleSlot(courtId, courtName, startTime, endTime, displayTime, price);
        },

        async suggestAlternatives(courtId, startTime) {
            const requestId = ++this.suggestionRequest;
            this.suggestionOpen = true;
            this.suggestionLoading = true;
            this.suggestionError = '';
            this.suggestions = [];
            this.$nextTick(() => this.$refs.suggestionPanel?.scrollIntoView({ behavior: 'smooth', block: 'nearest' }));
            try {
                const url = new URL(`{{ url('/api/courts') }}/${courtId}/suggestions`);
                url.searchParams.set('date', this.selectedDate);
                url.searchParams.set('start', startTime);
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('Request failed');
                const data = await response.json();
                if (requestId === this.suggestionRequest) this.suggestions = data.suggestions || [];
            } catch (error) {
                if (requestId === this.suggestionRequest) this.suggestionError = 'Không tải được gợi ý. Vui lòng thử lại.';
            } finally {
                if (requestId === this.suggestionRequest) this.suggestionLoading = false;
            }
        },

        isSlotAvailable(courtId, startTime) {
            return (this.slotAvailabilityByCourt[courtId] || []).some(slot =>
                slot.start_time === startTime && slot.is_available
            );
        },

        slotLabel(courtId, startTime, price) {
            const slot = (this.slotAvailabilityByCourt[courtId] || []).find(item => item.start_time === startTime);
            if (!slot || slot.is_available) return price;
            if (slot.status === 'past') return 'Đã qua';
            if (slot.status === 'maintenance') return 'Bảo trì';
            return slot.status === 'held' ? 'Đang giữ' : 'Đã đặt';
        },

        unavailableSlotClass(courtId, startTime) {
            const slot = (this.slotAvailabilityByCourt[courtId] || []).find(item => item.start_time === startTime);
            if (slot?.status === 'maintenance') {
                return 'bg-orange-100 text-orange-800 border-orange-300 cursor-not-allowed opacity-90';
            }
            if (slot?.status === 'held') {
                return 'bg-amber-100 text-amber-800 border-amber-300 cursor-not-allowed opacity-90';
            }
            if (slot?.status === 'booked') {
                return 'bg-slate-200 text-slate-500 border-slate-300 cursor-not-allowed opacity-90';
            }
            return 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed opacity-65';
        },

        courtHasAvailableSlot(courtId) {
            if (this.selectedTimeSlot === 'all') return true;
            return (this.slotAvailabilityByCourt[courtId] || []).some(slot =>
                slot.start_time === this.selectedTimeSlot && slot.is_available
            );
        },

        get filteredCourtCount() {
            if (this.selectedTimeSlot === 'all') return Object.keys(this.slotAvailabilityByCourt).length;
            return Object.keys(this.slotAvailabilityByCourt).filter(courtId => this.courtHasAvailableSlot(courtId)).length;
        },

        setDate(date) {
            this.selectedDate = date;
            window.location.href = "{{ route('venues.show', $venue->slug) }}?date=" + date;
        },

        changeDate() {
            window.location.href = "{{ route('venues.show', $venue->slug) }}?date=" + this.selectedDate;
        },

        toggleSlot(courtId, courtName, startTime, endTime, displayTime, price) {
            if (!this.isSlotAvailable(courtId, startTime)) return;
            const index = this.selectedSlots.findIndex(s => s.court_id === courtId && s.start_time === startTime);
            if (index > -1) {
                this.selectedSlots.splice(index, 1);
                this.selectionError = '';
            } else {
                const selectedOnCourt = this.selectedSlots.filter(slot => slot.court_id === courtId);
                const startMinutes = this.timeToMinutes(startTime);
                const slotDuration = this.slotDurationMinutes;
                const maximumMinutes = Math.round(this.maxDurationHours * 60);

                if (selectedOnCourt.length > 0) {
                    const firstStart = Math.min(...selectedOnCourt.map(slot => this.timeToMinutes(slot.start_time)));
                    const lastEnd = Math.max(...selectedOnCourt.map(slot => this.timeToMinutes(slot.end_time)));
                    if (startMinutes !== firstStart - slotDuration && startMinutes !== lastEnd) {
                        this.selectionError = 'Các khung giờ trên cùng một sân phải được chọn liên tiếp.';
                        return;
                    }
                }
                if ((selectedOnCourt.length + 1) * slotDuration > maximumMinutes) {
                    this.selectionError = `Mỗi sân chỉ được đặt tối đa ${this.maxDurationHours} giờ liên tiếp trong một lần.`;
                    return;
                }

                this.selectionError = '';
                this.selectedSlots.push({
                    court_id: courtId,
                    court_name: courtName,
                    start_time: startTime,
                    end_time: endTime,
                    display_time: displayTime,
                    price: price
                });
            }
        },

        isSlotSelected(courtId, startTime) {
            return this.selectedSlots.some(s => s.court_id === courtId && s.start_time === startTime);
        },

        get totalPrice() {
            return this.selectedSlots.reduce((acc, slot) => acc + slot.price, 0) + this.serviceTotal;
        },

        get serviceTotal() {
            return Object.entries(this.serviceQuantities).reduce((total, [productId, quantity]) => {
                return total + (Number(quantity) || 0) * (Number(this.servicePrices[productId]) || 0);
            }, 0);
        },

        get selectedVoucher() {
            return this.savedVouchers.find(voucher => voucher.code === this.selectedVoucherCode) || null;
        },

        get voucherEligible() {
            return !this.selectedVoucher || this.totalPrice >= Number(this.selectedVoucher.min_order_amount || 0);
        },

        get voucherMinimumMessage() {
            if (!this.selectedVoucher || this.voucherEligible) return '';
            return `Voucher cần đơn tối thiểu ${this.formatMoney(Number(this.selectedVoucher.min_order_amount || 0))}.`;
        },

        get voucherDiscountAmount() {
            if (!this.selectedVoucher || !this.voucherEligible) return 0;
            const voucher = this.selectedVoucher;
            let discount = voucher.discount_type === 'percent'
                ? this.totalPrice * Number(voucher.discount_value || 0) / 100
                : Math.min(this.totalPrice, Number(voucher.discount_value || 0));
            const maximumDiscount = Number(voucher.max_discount_amount || 0);
            if (maximumDiscount > 0) discount = Math.min(discount, maximumDiscount);
            return Math.min(this.totalPrice, discount);
        },

        get discountedTotalPrice() {
            return Math.max(0, this.totalPrice - this.voucherDiscountAmount);
        },

        get depositDue() {
            return Math.min(this.discountedTotalPrice, Math.round(this.discountedTotalPrice * this.depositPercentage / 100));
        },

        get balanceDue() {
            return Math.max(0, this.discountedTotalPrice - this.depositDue);
        },

        get dueNow() {
            return this.paymentMode === 'deposit' ? this.depositDue : this.discountedTotalPrice;
        },

        formatMoney(amount) {
            return new Intl.NumberFormat('vi-VN').format(amount) + 'đ';
        },

        formatDate(dateStr) {
            const parts = dateStr.split('-');
            if (parts.length === 3) {
                return parts[2] + '/' + parts[1] + '/' + parts[0];
            }
            return dateStr;
        },

        timeToMinutes(time) {
            if (time.startsWith('24:00')) return 24 * 60;
            const parts = time.split(':').map(Number);
            return (parts[0] * 60) + parts[1];
        }
    }
}
</script>
@endsection
