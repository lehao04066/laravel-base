@extends('layouts.admin')

@section('title', 'Danh mục hệ thống - GoSport')
@section('page_title', 'Danh mục hệ thống')

@section('content')
<div class="space-y-6">
    @if($errors->has('catalog'))<div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">{{ $errors->first('catalog') }}</div>@endif
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="mb-1 font-bold text-slate-900">Tỉnh / thành phố và quận / huyện</h2>
        <p class="mb-4 text-xs text-slate-500">Không thể xóa địa điểm đang được cụm sân sử dụng. Đổi tên địa điểm sẽ đồng bộ các cụm sân liên quan.</p>
        <form method="POST" action="{{ route('admin.catalog.locations.store') }}" class="mb-4 grid gap-2 sm:grid-cols-[1fr_1fr_auto]">@csrf
            <input name="city" required maxlength="100" value="{{ old('city') }}" placeholder="Tỉnh / thành phố" class="rounded-xl border-slate-200 text-sm">
            <input name="district" required maxlength="100" value="{{ old('district') }}" placeholder="Quận / huyện" class="rounded-xl border-slate-200 text-sm">
            <button class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white">Thêm địa điểm</button>
        </form>
        <div class="divide-y divide-slate-100">
            @forelse($locations as $location)
                <div class="grid gap-2 py-3 sm:grid-cols-[1fr_1fr_auto_auto] sm:items-center">
                    <form id="location-{{ $location->id }}" method="POST" action="{{ route('admin.catalog.locations.update', $location) }}" class="contents">@csrf @method('PUT')
                        <input name="city" required maxlength="100" value="{{ $location->city }}" class="rounded-lg border-slate-200 text-sm">
                        <input name="district" required maxlength="100" value="{{ $location->district }}" class="rounded-lg border-slate-200 text-sm">
                        <button class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-bold text-slate-700">Lưu · {{ $location->venues_count }} cụm</button>
                    </form>
                    <form method="POST" action="{{ route('admin.catalog.locations.destroy', $location) }}" onsubmit="return confirm('Xóa địa điểm này?')">@csrf @method('DELETE')<button class="rounded-lg px-3 py-2 text-xs font-bold text-rose-600" @disabled($location->venues_count > 0)>Xóa</button></form>
                </div>
            @empty <p class="py-4 text-sm text-slate-500">Chưa có địa điểm.</p> @endforelse
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-bold text-slate-900">Tiện ích</h2>
            <form method="POST" action="{{ route('admin.catalog.amenities.store') }}" class="mb-4 grid gap-2 sm:grid-cols-[1fr_1fr_auto]">@csrf
                <input name="name" required maxlength="100" placeholder="Tên tiện ích" class="rounded-xl border-slate-200 text-sm">
                <input name="icon" required maxlength="80" placeholder="Material icon (local_parking)" class="rounded-xl border-slate-200 text-sm">
                <button class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white">Thêm</button>
            </form>
            <div class="divide-y divide-slate-100">
                @foreach($amenities as $amenity)
                    <div class="flex flex-wrap items-center gap-2 py-3">
                        <form method="POST" action="{{ route('admin.catalog.amenities.update', $amenity) }}" class="grid min-w-0 flex-1 gap-2 sm:grid-cols-[1fr_1fr_auto]">@csrf @method('PUT')
                            <input name="name" required maxlength="100" value="{{ $amenity->name }}" class="rounded-lg border-slate-200 text-sm">
                            <input name="icon" required maxlength="80" value="{{ $amenity->icon }}" class="rounded-lg border-slate-200 text-sm">
                            <button class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-bold">Lưu</button>
                        </form>
                        <form method="POST" action="{{ route('admin.catalog.amenities.destroy', $amenity) }}" onsubmit="return confirm('Xóa tiện ích này?')">@csrf @method('DELETE')<button class="px-2 py-2 text-xs font-bold text-rose-600" @disabled($amenity->venues_count > 0)>Xóa · {{ $amenity->venues_count }}</button></form>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 font-bold text-slate-900">Loại sân</h2>
            <form method="POST" action="{{ route('admin.catalog.court-types.store') }}" class="mb-4 grid gap-2 sm:grid-cols-[1fr_1fr_auto_auto]">@csrf
                <input name="name" required maxlength="100" placeholder="Tên loại sân" class="rounded-xl border-slate-200 text-sm">
                <input name="description" maxlength="255" placeholder="Mô tả" class="rounded-xl border-slate-200 text-sm">
                <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="is_premium" value="1"> Cao cấp</label>
                <button class="rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white">Thêm</button>
            </form>
            <div class="divide-y divide-slate-100">
                @foreach($courtTypes as $courtType)
                    <div class="flex flex-wrap items-center gap-2 py-3">
                        <form method="POST" action="{{ route('admin.catalog.court-types.update', $courtType) }}" class="grid min-w-0 flex-1 gap-2 sm:grid-cols-[1fr_1fr_auto_auto]">@csrf @method('PUT')
                            <input name="name" required maxlength="100" value="{{ $courtType->name }}" class="rounded-lg border-slate-200 text-sm">
                            <input name="description" maxlength="255" value="{{ $courtType->description }}" class="rounded-lg border-slate-200 text-sm">
                            <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="is_premium" value="1" @checked($courtType->is_premium)> Cao cấp</label>
                            <button class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-bold">Lưu</button>
                        </form>
                        <form method="POST" action="{{ route('admin.catalog.court-types.destroy', $courtType) }}" onsubmit="return confirm('Xóa loại sân này?')">@csrf @method('DELETE')<button class="px-2 py-2 text-xs font-bold text-rose-600" @disabled($courtType->courts_count > 0)>Xóa · {{ $courtType->courts_count }}</button></form>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection
