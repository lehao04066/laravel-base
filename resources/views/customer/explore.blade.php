@extends('layouts.main')

@section('title', 'Khám Phá Cụm Sân Cầu Lông GoSport - Đặt Sân Trực Tuyến')

@section('content')
@foreach($banners as $banner)
    <a href="{{ route('hub.show', $banner->slug) }}" class="relative block min-h-40 overflow-hidden bg-slate-900">
        <img src="{{ $banner->thumbnail }}" alt="" class="h-40 w-full object-cover opacity-70">
        <span class="absolute bottom-4 left-6 rounded bg-slate-900/80 px-3 py-1 text-lg font-bold text-white">{{ $banner->title }}</span>
    </a>
@endforeach
<section class="relative isolate overflow-hidden px-4 py-14 text-white sm:px-6 sm:py-16 lg:px-8">
    <img src="https://images.unsplash.com/photo-1775993167393-f2add1f8eec2?w=2200&auto=format&fit=crop&q=85" alt="Sân cầu lông trong nhà" class="absolute inset-0 -z-20 h-full w-full object-cover object-center">
    <div class="absolute inset-0 -z-10 bg-gradient-to-b from-slate-950/80 via-blue-950/85 to-slate-950/95"></div>
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(#38bdf8_1px,transparent_1px)] opacity-10 [background-size:20px_20px]"></div>

    <div class="relative z-10 mx-auto max-w-7xl text-center">
        <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-blue-400/30 bg-blue-500/20 px-3.5 py-1.5 text-xs font-bold text-blue-300"><span class="h-2 w-2 animate-ping rounded-full bg-emerald-400"></span>HỆ THỐNG ĐẶT SÂN CẦU LÔNG GOSPORT</div>
        <h1 class="mx-auto mb-5 max-w-4xl font-headline text-3xl font-extrabold leading-tight tracking-tight sm:text-5xl lg:text-6xl">Tìm sân phù hợp<br><span class="bg-gradient-to-r from-blue-400 via-teal-300 to-emerald-400 bg-clip-text text-transparent">Đặt giờ nhanh chóng</span></h1>
        <p class="mx-auto mb-9 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">Lọc theo khoảng cách, giá thuê, khu vực, loại sân và khung giờ còn trống.</p>

        <div class="mx-auto max-w-6xl rounded-3xl bg-white p-4 text-left text-slate-800 shadow-2xl sm:p-6">
            <form id="venue-search-form" method="GET" action="{{ route('explore') }}" class="space-y-4" novalidate>
                @if($favoritesOnly)<input type="hidden" name="favorites" value="1">@endif
                <input type="hidden" name="latitude" id="search-latitude" value="{{ request('latitude') }}">
                <input type="hidden" name="longitude" id="search-longitude" value="{{ request('longitude') }}">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <label class="text-xs font-semibold text-slate-600 lg:col-span-2">Từ khóa
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Tên sân, đường, quận..." class="mt-1 h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm font-medium focus:border-blue-600 focus:bg-white focus:outline-none">
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Tỉnh / thành phố
                        <select name="city" class="mt-1 h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:outline-none"><option value="all">Tất cả thành phố</option>@foreach($cities as $city)<option value="{{ $city }}" @selected(request('city') === $city)>{{ $city }}</option>@endforeach</select>
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Quận / khu vực
                        <select name="district" class="mt-1 h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:outline-none"><option value="all">Tất cả khu vực</option>@foreach($districts as $district)<option value="{{ $district }}" @selected(request('district') === $district)>{{ $district }}</option>@endforeach</select>
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Giá thấp nhất / giờ
                        <input type="number" name="min_price" min="0" max="20000000" step="1" value="{{ request('min_price') }}" placeholder="Không giới hạn" class="mt-1 h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:outline-none">
                        @error('min_price')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Giá cao nhất / giờ
                        <input type="number" name="max_price" min="0" max="20000000" step="1" value="{{ request('max_price') }}" placeholder="Không giới hạn" class="mt-1 h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:outline-none">
                        @error('max_price')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Loại sân
                        <select name="court_type_id" class="mt-1 h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:outline-none"><option value="">Tất cả loại sân</option>@foreach($courtTypes as $type)<option value="{{ $type->id }}" @selected((string) request('court_type_id') === (string) $type->id)>{{ $type->name }}</option>@endforeach</select>
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Không gian sân
                        <select name="environment" class="mt-1 h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:outline-none">
                            <option value="">Trong nhà / ngoài trời</option>
                            <option value="indoor" @selected(request('environment') === 'indoor')>Trong nhà</option>
                            <option value="outdoor" @selected(request('environment') === 'outdoor')>Ngoài trời</option>
                        </select>
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Sắp xếp
                        <select name="sort" id="venue-sort" class="mt-1 h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-blue-600 focus:outline-none"><option value="recommended" @selected($sort === 'recommended')>Đề xuất</option><option value="distance" @selected($sort === 'distance')>Gần tôi nhất</option><option value="price_asc" @selected($sort === 'price_asc')>Giá thấp đến cao</option><option value="price_desc" @selected($sort === 'price_desc')>Giá cao đến thấp</option></select>
                    </label>
                </div>

                @if($amenities->isNotEmpty())
                    <fieldset class="rounded-2xl border border-slate-200 bg-slate-50/80 p-4 sm:p-5">
                        <legend class="px-2 text-sm font-bold text-slate-800">
                            <span class="material-symbols-outlined mr-1 align-middle text-lg text-blue-600" aria-hidden="true">tune</span>Tiện ích cần có
                        </legend>
                        <p class="mb-3 text-xs text-slate-500">Chọn các tiện ích bạn muốn có tại cụm sân.</p>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach($amenities as $amenity)
                                <label class="flex min-h-12 cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-blue-300 has-checked:border-blue-500 has-checked:bg-blue-50 has-checked:text-blue-700 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-blue-600">
                                    <span class="flex flex-1 items-center gap-2">
                                        <span class="material-symbols-outlined shrink-0 text-xl text-blue-600" aria-hidden="true">{{ $amenity->icon ?: 'check_circle' }}</span>
                                        <span class="flex-1">{{ $amenity->name }}</span>
                                    </span>
                                    <input type="checkbox" name="amenities[]" value="{{ $amenity->id }}" class="h-4 w-4 shrink-0 accent-blue-600" @checked(in_array($amenity->id, (array) request('amenities', [])))>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif
                <div class="grid gap-3 rounded-2xl bg-slate-50 p-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto_auto] lg:items-end">
                    <label class="text-xs font-semibold text-slate-600">Ngày chơi
                        <input type="date" name="date" min="{{ today()->toDateString() }}" value="{{ request('date') }}" class="mt-1 h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                        @error('date')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Từ giờ
                        <input type="time" name="start_time" value="{{ request('start_time') }}" class="mt-1 h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                        @error('start_time')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </label>
                    <label class="text-xs font-semibold text-slate-600">Đến giờ
                        <input type="time" name="end_time" value="{{ request('end_time') }}" class="mt-1 h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                        @error('end_time')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </label>
                    <button type="button" id="nearby-search" class="h-11 rounded-xl border border-blue-200 bg-white px-4 text-sm font-bold text-blue-700 hover:bg-blue-50"><span class="material-symbols-outlined mr-1 align-middle text-lg">my_location</span>Gần tôi</button>
                    <button type="submit" class="h-11 rounded-xl bg-blue-600 px-6 text-sm font-bold text-white shadow-lg shadow-blue-500/20 hover:bg-blue-700">Tìm sân</button>
                    <p class="text-xs text-slate-500 sm:col-span-2 lg:col-span-5">Chọn ngày và cả hai mốc giờ để chỉ hiện cụm sân có sân trống trong khung đó. <span id="location-status" class="font-semibold text-blue-700">@if($sort === 'distance' && ! $hasCoordinates) Bấm “Gần tôi” để cấp quyền vị trí và sắp xếp theo khoảng cách. @elseif($hasCoordinates) Đã nhận vị trí để sắp xếp sân gần nhất. @endif</span></p>
                </div>
                @if($errors->any())<div class="rounded-xl bg-rose-50 p-3 text-xs font-semibold text-rose-700">{{ $errors->first() }}</div>@endif
            </form>
        </div>
    </div>
</section>

<section id="venue-list" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="mb-8 flex items-end justify-between gap-4">
        <div><span class="text-xs font-bold uppercase tracking-wider text-blue-600">Hệ thống cơ sở</span><h2 class="mt-1 font-headline text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ $favoritesOnly ? 'Cụm sân yêu thích' : 'Cụm sân cầu lông đang mở' }}</h2><p class="mt-1 text-xs text-slate-500 sm:text-sm">Hiển thị kết quả phù hợp với bộ lọc bạn chọn.</p></div>
        <div class="flex shrink-0 items-center gap-3"><span class="text-xs font-bold text-slate-400">{{ $venues->count() }} cơ sở</span>@auth<a href="{{ $favoritesOnly ? route('explore') : route('explore', ['favorites' => 1]) }}" class="inline-flex h-10 items-center gap-1.5 rounded-xl border {{ $favoritesOnly ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-slate-200 bg-white text-slate-600' }} px-3 text-xs font-bold hover:border-rose-200 hover:text-rose-700"><span class="material-symbols-outlined text-lg" @if($favoritesOnly) style="font-variation-settings: 'FILL' 1" @endif>favorite</span>{{ $favoritesOnly ? 'Xem tất cả' : 'Sân yêu thích' }}</a>@endauth</div>
    </div>

    @if($venues->isEmpty())
        <div class="rounded-3xl border border-slate-200 bg-white p-12 text-center"><span class="material-symbols-outlined mb-3 text-5xl text-slate-300">{{ $favoritesOnly ? 'favorite' : 'search_off' }}</span><h3 class="text-lg font-bold text-slate-800">{{ $favoritesOnly ? 'Bạn chưa lưu cụm sân nào' : 'Không tìm thấy cụm sân phù hợp' }}</h3><p class="mt-1 text-xs text-slate-500">{{ $favoritesOnly ? 'Mở danh sách sân và bấm biểu tượng trái tim để lưu.' : 'Thử đổi khu vực, giá hoặc khung giờ khác.' }}</p><a href="{{ $favoritesOnly ? route('explore') : route('explore') }}" class="mt-4 inline-block rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white">{{ $favoritesOnly ? 'Khám phá sân' : 'Xóa bộ lọc' }}</a></div>
        @foreach(['Khung giờ gần nhất cùng ngày' => $suggestions, 'Cụm sân gần nhất còn trống đúng giờ' => $nearbySuggestions] as $heading => $offers)
            @if($offers->isNotEmpty())
                <h3 class="mt-5 font-bold">{{ $heading }}</h3>
                @foreach($offers as $offer)
                    <a class="block py-2 text-blue-700" href="{{ route('venues.show', ['slug' => $offer['venue']->slug, 'date' => request('date'), 'suggest_court' => $offer['court_id'], 'suggest_start' => $offer['suggest_start'], 'suggest_end' => $offer['suggest_end']]) }}">
                        {{ $offer['venue']->name }} · {{ $offer['from'] }}–{{ $offer['to'] }} · {{ number_format($offer['rate'], 0, ',', '.') }} đ/giờ
                        @isset($offer['km']) · {{ number_format($offer['km'], 1) }} km @endisset
                    </a>
                @endforeach
            @endif
        @endforeach
    @else
        <div class="grid grid-cols-1 gap-7 md:grid-cols-2 lg:grid-cols-3">
            @foreach($venues as $venue)
                <article class="group flex flex-col overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-md transition-all hover:shadow-xl">
                    <div class="relative aspect-video overflow-hidden bg-slate-900"><img onerror="this.onerror=null;this.src='{{ asset('images/venue-placeholder.svg') }}'" src="{{ $venue->featured_image ?? 'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?w=1200&auto=format&fit=crop&q=80' }}" alt="{{ $venue->name }}" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"><div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-black/30"></div>
                        <div class="absolute left-3 top-3"><span class="flex items-center gap-1.5 rounded-full bg-emerald-500 px-2.5 py-1 text-[11px] font-bold text-white shadow-md"><span class="h-1.5 w-1.5 rounded-full bg-white"></span>{{ $venue->courts->count() }} sân phù hợp</span></div>
                        <div class="absolute right-3 top-3">
                            @auth
                                @php($isSaved = $favoriteVenueIds->contains((int) $venue->id))
                                <form method="POST" action="{{ $isSaved ? route('venues.favorite.destroy', $venue) : route('venues.favorite.store', $venue) }}" novalidate>
                                    @csrf
                                    @if($isSaved) @method('DELETE') @endif
                                    <button type="submit" class="flex h-10 w-10 items-center justify-center rounded-full bg-white/95 text-rose-600 shadow-md transition hover:scale-105" title="{{ $isSaved ? 'Bỏ khỏi yêu thích' : 'Lưu sân yêu thích' }}" aria-label="{{ $isSaved ? 'Bỏ ' . $venue->name . ' khỏi yêu thích' : 'Lưu ' . $venue->name . ' vào yêu thích' }}">
                                        <span class="material-symbols-outlined" @if($isSaved) style="font-variation-settings: 'FILL' 1" @endif>favorite</span>
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('login') }}" class="flex h-10 w-10 items-center justify-center rounded-full bg-white/95 text-slate-600 shadow-md transition hover:text-rose-600" title="Đăng nhập để lưu sân" aria-label="Đăng nhập để lưu {{ $venue->name }}">
                                    <span class="material-symbols-outlined">favorite</span>
                                </a>
                            @endauth
                        </div>
                        <div class="absolute bottom-3 left-3 right-3 flex items-center justify-between gap-2 text-xs text-white"><div class="flex min-w-0 items-center gap-1 truncate font-medium"><span class="material-symbols-outlined text-sm text-blue-400">location_on</span><span class="truncate">{{ $venue->district }}, {{ $venue->city }}</span></div>@if(isset($venue->distance_km))<span class="shrink-0 rounded-md bg-slate-900/70 px-2 py-1 font-bold text-emerald-300">{{ number_format($venue->distance_km, 1) }} km</span>@else<span class="shrink-0 rounded-md bg-slate-900/60 px-2 py-0.5 text-[11px] font-bold text-emerald-300">{{ substr($venue->opening_time, 0, 5) }}–{{ substr($venue->closing_time, 0, 5) }}</span>@endif</div>
                    </div>
                    <div class="flex flex-1 flex-col justify-between p-6"><div><h3 class="font-headline text-xl font-bold text-slate-900 transition group-hover:text-blue-600"><a href="{{ route('venues.show', $venue->slug) }}">{{ $venue->name }}</a></h3><p class="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-500">{{ $venue->description ?? $venue->address }}</p><p class="mt-2 flex items-center gap-1 text-[11px] text-slate-400"><span class="material-symbols-outlined text-xs">pin_drop</span>{{ $venue->address }}</p>
                        @if(request('date') && request('start_time') && request('end_time'))<p class="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">Có {{ $venue->courts->count() }} sân trống · {{ request('date') }} · {{ request('start_time') }}–{{ request('end_time') }}</p>@endif
                        @if($venue->latitude !== null && $venue->longitude !== null)
                            <a class="text-sm text-blue-700" href="https://www.google.com/maps/search/?api=1&amp;query={{ $venue->latitude }},{{ $venue->longitude }}" target="_blank" rel="noopener">Xem vị trí trên bản đồ</a>
                        @endif
                    </div><div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4"><div><span class="block text-[11px] font-medium text-slate-400">Giá thấp nhất</span><div class="flex items-baseline gap-1"><span class="font-headline text-lg font-extrabold text-blue-600">{{ number_format($venue->min_hourly_price ?? 150000, 0, ',', '.') }}đ</span><span class="text-[11px] text-slate-500">/giờ</span></div></div><a href="{{ route('venues.show', ['slug' => $venue->slug, 'date' => request('date')]) }}" class="flex items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-blue-500/20 transition hover:bg-blue-700"><span>Chọn giờ sân</span><span class="material-symbols-outlined text-sm">chevron_right</span></a></div></div>
                </article>
            @endforeach
        </div>
    @endif
</section>

<script>
(() => {
    const button = document.getElementById('nearby-search');
    const form = document.getElementById('venue-search-form');
    const status = document.getElementById('location-status');
    if (!button || !form) return;

    const dateInput = form.elements.date;
    const startInput = form.elements.start_time;
    const updateTimeLimits = () => {
        const parts = Object.fromEntries(new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Ho_Chi_Minh', year: 'numeric', month: '2-digit', day: '2-digit',
            hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
        }).formatToParts(new Date()).map(part => [part.type, part.value]));
        const today = `${parts.year}-${parts.month}-${parts.day}`;
        dateInput.min = today;
        startInput.min = dateInput.value === today ? `${parts.hour}:${parts.minute}` : '';
    };
    dateInput.addEventListener('change', updateTimeLimits);
    updateTimeLimits();
    setInterval(updateTimeLimits, 60000);

    form.querySelectorAll('input[type="number"][min="0"]').forEach(input => {
        input.addEventListener('input', () => {
            if (input.value !== '' && Number(input.value) < 0) input.value = '0';
        });
    });

    button.addEventListener('click', () => {
        if (!navigator.geolocation) {
            status.textContent = 'Trình duyệt này không hỗ trợ định vị.';
            return;
        }
        status.textContent = 'Đang lấy vị trí của bạn…';
        navigator.geolocation.getCurrentPosition((position) => {
            document.getElementById('search-latitude').value = position.coords.latitude;
            document.getElementById('search-longitude').value = position.coords.longitude;
            document.getElementById('venue-sort').value = 'distance';
            form.requestSubmit();
        }, () => {
            status.textContent = 'Không lấy được vị trí. Hãy cho phép trình duyệt truy cập vị trí rồi thử lại.';
        }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 300000 });
    });
})();
</script>
@endsection
