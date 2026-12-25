@extends('layouts.admin')

@section('title', 'Chỉnh Sửa Cụm Sân & Sân Con - GoSport Admin')
@section('page_title', 'Chỉnh Sửa: ' . $venue->name)

@section('content')
@push('styles')
    <style>[x-cloak] { display: none !important; }</style>
@endpush

<div class="space-y-8 max-w-6xl mx-auto" x-data="venueOperationManager()" @if(($errors->has('reason') || $errors->has('locked_until') || $errors->has('effective_at')) && old('operation_id')) x-init="restoreOperation({ target: @js(old('operation_target', 'court')), id: @js(old('operation_id')), name: @js(old('operation_name')), action: @js(old('operation_action', 'deactivate')), effectiveAt: @js(old('effective_at', '')), lockedUntil: @js(old('locked_until', '')), reason: @js(old('reason', '')) })" @endif>
    @if($errors->has('court'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800" role="alert">{{ $errors->first('court') }}</div>
    @endif

    <!-- Top Action Ribbon -->
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.venues.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-slate-500 hover:text-slate-800 transition">
            <span class="material-symbols-outlined text-lg">arrow_back</span>
            <span>Quay lại danh sách cụm sân</span>
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('venues.show', $venue->slug) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-bold hover:bg-slate-50 transition shadow-xs">
                <span class="material-symbols-outlined text-base text-blue-600">visibility</span>
                <span>Xem Trang Khách</span>
            </a>

            @if(! Auth::user()->isSuperAdmin())
            @elseif($venue->is_active)
                <button type="button" @click="openOperation({ target: 'venue', id: {{ $venue->id }}, name: @js($venue->name), action: 'deactivate' })" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 text-xs font-bold transition shadow-xs">
                    <span class="material-symbols-outlined text-base">pause_circle</span>
                    <span>Ngừng hoạt động</span>
                </button>
            @else
                <form method="POST" action="{{ route('admin.venues.toggle', $venue->id) }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 text-xs font-bold transition shadow-xs">
                        <span class="material-symbols-outlined text-base">play_circle</span>
                        <span>Kích hoạt lại</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- 1. Venue Details Form -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <div class="mb-6 pb-6 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900 font-headline">Thông Tin Cụm Sân</h2>
                <p class="text-xs text-slate-500 mt-1">Cập nhật thông tin địa chỉ, liên hệ và thời gian hoạt động của cụm sân.</p>
            </div>
            <div>
                @if($venue->is_active)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-bold text-xs">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Đang hoạt động
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 font-bold text-xs">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Ngừng hoạt động
                    </span>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('admin.venues.update', $venue->id) }}" enctype="multipart/form-data" class="space-y-6" novalidate>
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tên cụm sân *</label>
                    <input type="text" name="name" value="{{ old('name', $venue->name) }}" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-blue-600 focus:bg-white">
                    @error('name')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Địa chỉ chi tiết *</label>
                    <input type="text" name="address" value="{{ old('address', $venue->address) }}" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-blue-600 focus:bg-white">
                    @error('address')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Quận / Huyện *</label>
                    <input type="text" name="district" list="venue-district-options" value="{{ old('district', $venue->district) }}" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-blue-600 focus:bg-white">
                    @error('district')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tỉnh / Thành phố</label>
                    <input type="text" name="city" list="venue-city-options" value="{{ old('city', $venue->city) }}" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-blue-600 focus:bg-white">
                    @error('city')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Số điện thoại *</label>
                    <input type="text" name="phone" value="{{ old('phone', $venue->phone) }}" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-blue-600 focus:bg-white">
                    @error('phone')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Email liên hệ</label>
                    <input type="text" name="email" value="{{ old('email', $venue->email) }}" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-blue-600 focus:bg-white">
                    @error('email')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Giờ mở cửa mặc định *</label>
                    <input type="time" name="opening_time" value="{{ old('opening_time', substr($venue->opening_time, 0, 5)) }}" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-blue-600 focus:bg-white">
                    @error('opening_time')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Giờ đóng cửa mặc định *</label>
                    <input type="time" name="closing_time" value="{{ old('closing_time', substr($venue->closing_time, 0, 5)) }}" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-blue-600 focus:bg-white">
                    <p class="mt-1 text-[11px] text-slate-500">Nhập 00:00 nếu sân đóng cửa đúng nửa đêm.</p>
                    @error('closing_time')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2 rounded-xl border border-blue-100 bg-blue-50/50 p-4">
                    <h3 class="mb-3 text-xs font-extrabold uppercase tracking-wide text-slate-800">Chính sách đặt và hủy</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-slate-700">Thời lượng tối thiểu (phút)</label>
                            <input type="number" min="30" max="240" step="30" name="minimum_booking_minutes" value="{{ old('minimum_booking_minutes', $venue->minimum_booking_minutes ?? $venue->slot_duration_minutes ?? 60) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                            @error('minimum_booking_minutes')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-slate-700">Đặt trước tối đa (ngày, để trống là không giới hạn)</label>
                            <input type="number" min="1" max="730" name="maximum_advance_days" value="{{ old('maximum_advance_days', $venue->maximum_advance_days) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                            @error('maximum_advance_days')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-slate-700">Mốc hoàn tiền đủ trước giờ chơi (giờ)</label>
                            <input type="number" min="0" max="8760" name="cancellation_cutoff_hours" value="{{ old('cancellation_cutoff_hours', $venue->cancellation_cutoff_hours) }}" placeholder="Để trống: dùng mặc định {{ $defaultCancellationCutoffHours }} giờ" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                            <p class="mt-1 text-xs text-slate-500">Để trống để cụm sân tiếp tục nhận mặc định từ Chính sách chung ({{ $defaultCancellationCutoffHours }} giờ).</p>
                            @error('cancellation_cutoff_hours')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-slate-700">Tỷ lệ hoàn tiền đủ điều kiện (%)</label>
                            <input type="number" min="0" max="100" step="0.01" name="cancellation_refund_percentage" value="{{ old('cancellation_refund_percentage', $venue->cancellation_refund_percentage) }}" placeholder="Để trống: dùng mặc định {{ $defaultCancellationRefundPercentage }}%" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                            <p class="mt-1 text-xs text-slate-500">Để trống để cụm sân tiếp tục nhận mặc định từ Chính sách chung ({{ $defaultCancellationRefundPercentage }}%).</p>
                            @error('cancellation_refund_percentage')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Ảnh đại diện</label>
                    <div x-data="{ fileName: '' }" class="flex h-12 items-center overflow-hidden rounded-xl border bg-slate-50 transition focus-within:bg-white {{ $errors->has('featured_image') ? 'border-rose-500 focus-within:border-rose-500' : 'border-slate-200 focus-within:border-blue-600' }}">
                        <input id="featured_image" type="file" name="featured_image" class="sr-only" @change="fileName = $event.target.files[0]?.name || ''">
                        <span class="min-w-0 flex-1 truncate px-4 text-sm {{ $errors->has('featured_image') ? 'text-rose-600' : 'text-slate-500' }}" x-text="fileName || 'Chưa chọn ảnh mới'"></span>
                        <label for="featured_image" title="Chọn ảnh đại diện mới" class="inline-flex h-full w-12 shrink-0 cursor-pointer items-center justify-center border-l border-slate-200 text-slate-500 transition hover:bg-blue-50 hover:text-blue-600">
                            <span class="material-symbols-outlined text-xl">add_photo_alternate</span>
                        </label>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Định dạng JPG, PNG hoặc WEBP, tối đa 5MB. Để trống nếu muốn giữ ảnh hiện tại.</p>
                    @if($venue->featured_image)
                        <img src="{{ $venue->featured_image }}" alt="{{ $venue->name }}" class="mt-3 h-28 w-48 rounded-xl object-cover border border-slate-200">
                    @endif
                    @error('featured_image')<p class="mt-1.5 flex items-center gap-1 text-xs font-medium text-rose-600"><span class="material-symbols-outlined text-sm">error</span>{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Mô tả cụm sân</label>
                    <textarea name="description" rows="3" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-blue-600 focus:bg-white">{{ old('description', $venue->description) }}</textarea>
                    @error('description')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Tiện ích</label>
                    @php($selectedAmenities = collect(old('amenity_ids', $venue->amenities->pluck('id')->all()))->map(fn ($id) => (int) $id))
                    <div class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2 lg:grid-cols-3">
                        @forelse($amenities as $amenity)
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700 hover:border-blue-300">
                                <input type="checkbox" name="amenity_ids[]" value="{{ $amenity->id }}" @checked($selectedAmenities->contains($amenity->id)) class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                <span class="material-symbols-outlined text-lg text-blue-600">{{ $amenity->icon }}</span>
                                <span>{{ $amenity->name }}</span>
                            </label>
                        @empty
                            <p class="text-xs text-slate-500 sm:col-span-2 lg:col-span-3">Chưa có tiện ích nào trong hệ thống.</p>
                        @endforelse
                    </div>
                    @error('amenity_ids')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    @error('amenity_ids.*')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nội quy cụm sân</label>
                    <textarea name="house_rules" rows="5" placeholder="Mỗi nội quy nên viết trên một dòng." class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-blue-600 focus:bg-white">{{ old('house_rules', $venue->house_rules) }}</textarea>
                    <p class="mt-1 text-xs text-slate-500">Nội quy sẽ hiển thị trên trang chi tiết để khách hàng đọc trước khi đặt sân.</p>
                    @error('house_rules')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <datalist id="venue-district-options">@foreach($locations->pluck('district')->unique()->sort() as $district)<option value="{{ $district }}">@endforeach</datalist>
            <datalist id="venue-city-options">@foreach($locations->pluck('city')->unique()->sort() as $city)<option value="{{ $city }}">@endforeach</datalist>

            <div class="flex justify-end pt-4 border-t border-slate-100">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-md shadow-blue-500/20 transition">
                    Lưu Thay Đổi Cụm Sân
                </button>
            </div>
        </form>
    </div>

    <!-- 2. Child Courts Management -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8" x-data="{ addingCourt: false }">
        <div class="mb-6 pb-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-slate-900 font-headline">Hệ Thống Sân Con (Child Courts)</h2>
                <p class="text-xs text-slate-500 mt-1">Quản lý từng sân con độc lập trong cụm sân: đặt tên, đổi số sân, và ngừng/kích hoạt hoạt động.</p>
            </div>

            <button @click="addingCourt = !addingCourt" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-sm shadow-emerald-500/20">
                <span class="material-symbols-outlined text-base">add</span>
                <span x-text="addingCourt ? 'Đóng form' : 'Thêm Sân Con'">Thêm Sân Con</span>
            </button>
        </div>

        <!-- Add Child Court Form Drawer -->
        <div x-show="addingCourt" x-transition class="mb-6 p-5 rounded-2xl bg-emerald-50/50 border border-emerald-200">
            <h3 class="text-sm font-bold text-emerald-900 mb-3">Thêm Sân Con Mới</h3>
            <form method="POST" action="{{ route('admin.courts.store', $venue->id) }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end" novalidate>
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Số thứ tự sân *</label>
                    <input type="number" name="court_number" value="{{ ($venue->courts->max('court_number') ?? 0) + 1 }}" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-emerald-600">
                    @error('court_number')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Tên sân con *</label>
                    <input type="text" name="name" placeholder="Ví dụ: Sân 9 - Center Court" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-emerald-600">
                    @error('name')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Trong nhà / ngoài trời</label>
                    <select name="environment" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-emerald-600">
                        <option value="">Chưa chọn</option>
                        <option value="indoor" @selected(old('environment') === 'indoor')>Trong nhà</option>
                        <option value="outdoor" @selected(old('environment') === 'outdoor')>Ngoài trời</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Loại thảm sân</label>
                    <input type="text" name="surface_type" value="Yonex BWF Standard" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-emerald-600">
                </div>

                <div>
                    <button type="submit" class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-sm transition">
                        Lưu Sân Con
                    </button>
                </div>
            </form>
        </div>

        <!-- Courts Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-[11px] uppercase tracking-wider font-bold text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Số Sân</th>
                        <th class="px-4 py-3">Tên Sân Con</th>
                        <th class="px-4 py-3">Khu vực</th>
                        <th class="px-4 py-3">Mặt Thảm</th>
                        <th class="px-4 py-3">Trạng Thái</th>
                        <th class="px-4 py-3 text-right">Hành Động</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium">
                    @forelse($venue->courts->sortBy('court_number') as $c)
                        <tr class="hover:bg-slate-50/60 transition" x-data="{ editing: false }">
                            <td class="px-4 py-3 font-bold text-slate-900">
                                Sân {{ $c->court_number }}
                            </td>
                            <td class="px-4 py-3">
                                <div x-show="!editing">
                                    <div class="font-bold text-slate-900">{{ $c->name }}</div>
                                </div>
                                <div x-show="editing" class="space-y-1">
                                    <form id="edit-court-{{ $c->id }}" method="POST" action="{{ route('admin.courts.update', $c->id) }}" class="flex flex-wrap gap-2" novalidate>
                                        @csrf
                                        @method('PUT')
                                        <input type="number" name="court_number" value="{{ $c->court_number }}" class="w-16 px-2 py-1 bg-white border border-slate-300 rounded text-xs" title="Số thứ tự">
                                        <input type="text" name="name" value="{{ $c->name }}" class="px-2 py-1 bg-white border border-slate-300 rounded text-xs">
                                        @error('name')<p class="text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                                        <select name="environment" class="px-2 py-1 bg-white border border-slate-300 rounded text-xs" aria-label="Trong nhà hay ngoài trời">
                                            <option value="">Chưa chọn</option>
                                            <option value="indoor" @selected($c->environment === 'indoor')>Trong nhà</option>
                                            <option value="outdoor" @selected($c->environment === 'outdoor')>Ngoài trời</option>
                                        </select>
                                        <input type="text" name="surface_type" value="{{ $c->surface_type }}" class="px-2 py-1 bg-white border border-slate-300 rounded text-xs">
                                        <button type="submit" class="px-2 py-1 bg-blue-600 text-white rounded text-xs font-bold">Lưu</button>
                                        <button type="button" @click="editing = false" class="px-2 py-1 bg-slate-200 text-slate-700 rounded text-xs">Hủy</button>
                                    </form>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ ['indoor' => 'Trong nhà', 'outdoor' => 'Ngoài trời'][$c->environment] ?? 'Chưa chọn' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">
                                {{ $c->surface_type }}
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="space-y-1.5">
                                    @if($c->is_active)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Hoạt động
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 font-bold">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Ngừng hoạt động
                                        </span>
                                    @endif
                                    @foreach($c->maintenanceWindows->filter(fn ($maintenance) => in_array($maintenance->status, ['scheduled', 'in_progress'], true) && $maintenance->end_datetime?->isFuture()) as $maintenance)
                                        <span class="block max-w-[220px] rounded-lg bg-orange-50 px-2 py-1 text-[10px] font-bold text-orange-700" title="{{ $maintenance->reason }}">
                                            Bảo trì: {{ $maintenance->title }}<br>
                                            {{ $maintenance->start_datetime->format('d/m H:i') }} - {{ $maintenance->end_datetime->format('d/m H:i') }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <details class="relative text-left">
                                        <summary class="flex h-8 w-8 cursor-pointer list-none items-center justify-center rounded-lg p-1.5 text-orange-600 transition hover:bg-orange-50" title="Lập lịch bảo trì">
                                            <span class="material-symbols-outlined text-base">construction</span>
                                        </summary>
                                        <div class="absolute right-0 z-30 mt-2 w-80 rounded-2xl border border-slate-200 bg-white p-4 text-left shadow-2xl">
                                            <p class="mb-3 text-xs font-black text-slate-900">Lập lịch bảo trì · {{ $c->name }}</p>
                                            <form method="POST" action="{{ route('admin.courts.maintenance.store', $c->id) }}" class="space-y-2" novalidate>
                                                @csrf
                                                <input name="title" required placeholder="Nội dung bảo trì" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs">
                                                <textarea name="reason" rows="2" placeholder="Lý do / ghi chú" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs"></textarea>
                                                <label class="block text-[10px] font-bold text-slate-500">Bắt đầu
                                                    <input type="datetime-local" name="start_datetime" required value="{{ now()->addDay()->format('Y-m-d\\TH:i') }}" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs">
                                                </label>
                                                <label class="block text-[10px] font-bold text-slate-500">Kết thúc
                                                    <input type="datetime-local" name="end_datetime" required value="{{ now()->addDay()->addHours(2)->format('Y-m-d\\TH:i') }}" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs">
                                                </label>
                                                <button class="w-full rounded-lg bg-orange-500 px-3 py-2 text-xs font-bold text-white hover:bg-orange-600">Lưu lịch bảo trì</button>
                                            </form>
                                            @foreach($c->maintenanceWindows->filter(fn ($maintenance) => in_array($maintenance->status, ['scheduled', 'in_progress'], true) && $maintenance->end_datetime?->isFuture()) as $maintenance)
                                                <div class="mt-3 flex items-start justify-between gap-2 border-t border-slate-100 pt-3 text-[10px] text-slate-600">
                                                    <span>{{ $maintenance->title }} · {{ $maintenance->start_datetime->format('d/m H:i') }} - {{ $maintenance->end_datetime->format('d/m H:i') }}</span>
                                                    <form method="POST" action="{{ route('admin.courts.maintenance.cancel', $maintenance->id) }}">
                                                        @csrf
                                                        <button class="font-bold text-rose-600 hover:text-rose-800">Hủy</button>
                                                    </form>
                                                </div>
                                            @endforeach
                                        </div>
                                    </details>
                                    <button @click="editing = !editing" class="p-1.5 text-slate-500 hover:text-blue-600 rounded-lg hover:bg-slate-100 transition" title="Sửa thông tin sân">
                                        <span class="material-symbols-outlined text-base">edit</span>
                                    </button>

                                    @if($c->is_active)
                                        <button type="button" @click="openOperation({ target: 'court', id: {{ $c->id }}, name: @js($c->name), action: 'deactivate' })" class="p-1.5 rounded-lg text-amber-600 hover:bg-amber-50 transition" title="Ngừng hoạt động sân">
                                            <span class="material-symbols-outlined text-base">pause_circle</span>
                                        </button>
                                    @else
                                        <form method="POST" action="{{ route('admin.courts.toggle', $c->id) }}">
                                            @csrf
                                            <button type="submit" class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-50 transition" title="Kích hoạt lại sân">
                                                <span class="material-symbols-outlined text-base">play_circle</span>
                                            </button>
                                        </form>
                                    @endif

                                    <button type="button" @click="openOperation({ target: 'court', id: {{ $c->id }}, name: @js($c->name), action: 'delete' })" class="p-1.5 text-rose-500 hover:text-rose-700 rounded-lg hover:bg-rose-50 transition" title="Lập kế hoạch xoá sân">
                                        <span class="material-symbols-outlined text-base">delete</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-400 text-xs">
                                Cụm sân này hiện chưa có sân con nào. Vui lòng bấm "Thêm Sân Con" để tạo mới.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
<div x-cloak x-show="showOperation" x-transition.opacity class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/40 p-4" @keydown.escape.window="showOperation = false">
    <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl" @click.outside="showOperation = false">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-black text-slate-900" x-text="operation.action === 'delete' ? 'Lập kế hoạch xoá sân' : 'Lập kế hoạch ngưng hoạt động'"></h2>
                <p class="mt-1 text-xs text-slate-500"><span x-text="operation.target === 'venue' ? 'Cụm sân' : 'Sân con'"></span>: <span class="font-bold text-slate-800" x-text="operation.name"></span></p>
            </div>
            <button type="button" @click="showOperation = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700"><span class="material-symbols-outlined">close</span></button>
        </div>

        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
            <span x-text="operation.action === 'delete' ? 'Sân sẽ bị xoá mềm sau thời điểm này.' : 'Sân sẽ ngừng hoạt động ngay; để trống ngày khóa nếu muốn ngừng vĩnh viễn.'"></span>
            Các booking tương lai bị ảnh hưởng sẽ được huỷ và tạo yêu cầu hoàn tiền.
        </div>

        <form method="POST" :action="operation.actionUrl" class="mt-4 space-y-4" novalidate>
            @csrf
            <input type="hidden" name="operation_target" x-model="operation.target">
            <input type="hidden" name="operation_id" x-model="operation.id">
            <input type="hidden" name="operation_name" x-model="operation.name">
            <input type="hidden" name="operation_action" x-model="operation.action">
            <template x-if="operation.action === 'delete'"><input type="hidden" name="_method" value="DELETE"></template>
            <template x-if="operation.action === 'delete'">
                <label class="block text-xs font-bold text-slate-700">Thời điểm xoá
                    <input type="datetime-local" name="effective_at" x-model="operation.effectiveAt" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                    @error('effective_at')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                </label>
            </template>
            <template x-if="operation.action !== 'delete'">
                <label class="block text-xs font-bold text-slate-700">Khóa đến (để trống = khóa vĩnh viễn)
                    <input type="datetime-local" name="locked_until" x-model="operation.lockedUntil" class="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm focus:border-blue-600 focus:outline-none">
                    @error('locked_until')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
                </label>
            </template>
            <label class="block text-xs font-bold text-slate-700">Lý do và kế hoạch xử lý
                <textarea name="reason" x-model="operation.reason" rows="3" placeholder="Ví dụ: Bảo trì mặt sân, dự kiến hoàn tất sau 2 ngày..." class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-blue-600 focus:bg-white focus:outline-none"></textarea>
                @error('reason')<span class="mt-1 block text-xs font-semibold text-rose-600">{{ $message }}</span>@enderror
            </label>
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                <button type="button" @click="showOperation = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-600 hover:bg-slate-50">Hủy</button>
                <button type="submit" class="rounded-xl px-4 py-2 text-sm font-bold text-white" :class="operation.action === 'delete' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-amber-600 hover:bg-amber-700'" x-text="operation.action === 'delete' ? 'Lập kế hoạch xoá' : 'Lập kế hoạch ngưng'"></button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        function venueOperationManager() {
            return {
                showOperation: false,
                operation: { target: '', id: null, name: '', action: '', actionUrl: '', effectiveAt: '', lockedUntil: '', reason: '' },
                openOperation(operation) {
                    const baseUrl = operation.target === 'venue' ? @js(url('/admin/venues')) : @js(url('/admin/courts'));
                    const date = new Date(Date.now() + 60000);
                    const effectiveAt = new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
                    this.operation = {
                        target: operation.target,
                        id: operation.id,
                        name: operation.name,
                        action: operation.action,
                        actionUrl: baseUrl + '/' + operation.id + (operation.action === 'deactivate' ? '/toggle' : ''),
                        effectiveAt: operation.action === 'delete' ? effectiveAt : '',
                        lockedUntil: '',
                        reason: '',
                    };
                    this.showOperation = true;
                },
                restoreOperation(operation) {
                    this.openOperation(operation);
                    this.operation.effectiveAt = operation.effectiveAt;
                    this.operation.lockedUntil = operation.lockedUntil;
                    this.operation.reason = operation.reason;
                },
            };
        }
    </script>
@endpush
</div>
@endsection
