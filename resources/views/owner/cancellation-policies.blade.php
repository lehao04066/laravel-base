@extends('layouts.owner')

@section('title', 'Chính sách hủy & hoàn tiền - GoSport')

@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ route('owner.dashboard') }}" class="text-xs font-bold text-amber-400 hover:text-amber-300">← Về trang chủ Chủ sân</a>
        <p class="mt-4 text-xs font-bold uppercase tracking-[.2em] text-amber-400">Quản lý chính sách</p>
        <h1 class="mt-2 font-headline text-3xl font-bold text-white">Chính sách hủy &amp; hoàn tiền</h1>
        <p class="mt-2 text-sm text-slate-400">Chọn cụm sân để xem hoặc chỉnh các mốc hoàn tiền khách nhìn thấy khi hủy đơn.</p>
    </div>

    @forelse($venues as $venue)
        <section class="rounded-2xl border border-slate-800 bg-slate-900 p-5 sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="font-headline text-xl font-bold text-white">{{ $venue->name }}</h2>
                    <p class="mt-1 text-xs text-slate-400">{{ $venue->address ?: 'Chưa cập nhật địa chỉ' }}</p>
                    <span class="mt-3 inline-flex rounded-full px-3 py-1 text-[11px] font-bold {{ $venue->cancellationPolicies->isNotEmpty() ? 'bg-emerald-400/10 text-emerald-300' : 'bg-amber-400/10 text-amber-300' }}">
                        {{ $venue->cancellationPolicies->isNotEmpty() ? $venue->cancellationPolicies->count().' mốc đang áp dụng' : 'Chưa cài mốc riêng' }}
                    </span>
                </div>
                <a href="{{ route('owner.venues.show', $venue->id) }}#cancellation-policies" class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-400 px-4 py-2.5 text-xs font-bold text-slate-950 hover:bg-amber-300">
                    <span class="material-symbols-outlined text-base">edit_calendar</span>
                    Cấu hình chính sách
                </a>
            </div>

            @if($venue->cancellationPolicies->isNotEmpty())
                <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($venue->cancellationPolicies as $policy)
                        <div class="rounded-xl border border-slate-800 bg-slate-950/70 p-4">
                            <span class="block text-xs text-slate-400">Hủy trước ít nhất {{ $policy->min_hours_before_start }} giờ</span>
                            <strong class="mt-1 block text-lg text-amber-300">Hoàn {{ number_format((float) $policy->refund_percentage, 0) }}%</strong>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="mt-4 rounded-xl border border-dashed border-slate-700 p-4 text-xs text-slate-500">Chưa có mốc riêng cho cụm sân này. Nhấn “Cấu hình chính sách” để nhập mốc đầu tiên.</p>
            @endif
        </section>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-700 bg-slate-900 p-8 text-center">
            <span class="material-symbols-outlined text-4xl text-slate-600">storefront</span>
            <h2 class="mt-3 font-bold text-white">Tài khoản chưa được gán cụm sân</h2>
            <p class="mt-2 text-sm text-slate-400">Super Admin cần gán cụm sân cho tài khoản này trong mục Admin &amp; Khu vực.</p>
        </div>
    @endforelse
</div>
@endsection
