@extends('layouts.main')

@section('title', 'Phòng giao lưu - GoSport')

@section('content')
<section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <a href="{{ route('matchmaking') }}" class="text-sm font-semibold text-blue-600">← Quay lại danh sách kèo</a>

    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 mt-5">
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold">{{ $matchPost->match_type === 'singles' ? 'ĐÁNH ĐƠN' : 'ĐÁNH ĐÔI' }}</span>
            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold">{{ $matchPost->status === 'full' ? 'ĐỦ NGƯỜI' : 'ĐANG MỞ' }}</span>
        </div>
        <h1 class="font-headline text-3xl font-extrabold mt-4">{{ $matchPost->title }}</h1>
        <p class="text-slate-500 mt-2">{{ $matchPost->description ?: 'Phòng giao lưu GoSport' }}</p>

        <div class="grid grid-cols-2 sm:grid-cols-5 gap-4 mt-8">
            <div><p class="text-xs text-slate-400">Địa điểm</p><p class="font-semibold">{{ $matchPost->venue?->name ?? 'Chưa cập nhật' }}</p></div>
            <div><p class="text-xs text-slate-400">Thời gian</p><p class="font-semibold">{{ $matchPost->play_datetime->format('d/m/Y H:i') }}</p></div>
            <div><p class="text-xs text-slate-400">Trình độ BWF</p><p class="font-semibold">{{ str_replace('_', ' ', ucfirst($matchPost->target_level)) }}</p></div>
            <div><p class="text-xs text-slate-400">Tổng chi phí nhóm</p><p class="font-semibold">{{ number_format($matchPost->total_cost, 0, ',', '.') }}đ</p></div>
            <div><p class="text-xs text-slate-400">Phí dự kiến/người</p><p class="font-semibold text-blue-600">{{ number_format($matchPost->fee_per_player, 0, ',', '.') }}đ</p></div>
        </div>
        <p class="text-[11px] text-slate-400 mt-3">Phí chia đều cho {{ $matchPost->players_needed }} người, gồm cả người tạo kèo. Chênh lệch tối đa 1đ được phân bổ để tổng tiền khớp.</p>
    </div>

    <div class="grid md:grid-cols-[1fr_320px] gap-6 mt-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6">
            <h2 class="font-headline text-xl font-extrabold">Thành viên phòng ({{ $matchPost->players_joined }}/{{ $matchPost->players_needed }})</h2>
            <div class="divide-y divide-slate-100 mt-4">
                @foreach($matchPost->participants as $participant)
                    <div class="flex items-center justify-between gap-4 py-3">
                        <div>
                            <span class="font-semibold text-slate-700">{{ $participant->user?->name ?? 'Thành viên' }}</span>
                            @if($participant->user_id === $matchPost->user_id)
                                <span class="ml-1 text-[10px] uppercase tracking-wide text-blue-600 font-bold">Chủ kèo</span>
                            @endif
                            <p class="text-xs text-slate-400 mt-1">Phần chia: {{ number_format($participant->amount_due, 0, ',', '.') }}đ</p>
                        </div>
                        <span class="text-xs {{ $participant->deposit_status === 'paid' ? 'text-emerald-600' : 'text-amber-600' }} font-bold">
                            {{ $participant->deposit_status === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <aside class="bg-slate-900 text-white rounded-2xl p-6">
            <p class="text-xs text-blue-300 uppercase font-bold">Người tạo kèo</p>
            <h3 class="text-xl font-bold mt-2">{{ $matchPost->user?->name ?? 'Thành viên' }}</h3>
            @if($matchPost->user_id !== Auth::id() && $matchPost->status === 'open')
                <form method="POST" action="{{ route('matchmaking.join', $matchPost) }}" class="mt-6">
                    @csrf
                    <button class="w-full py-3 rounded-xl bg-blue-500 text-white font-bold">Tham gia phòng</button>
                </form>
            @elseif($matchPost->user_id === Auth::id())
                <p class="text-sm text-slate-300 mt-4">Bạn là chủ phòng giao lưu này.</p>
            @elseif($matchPost->status === 'full')
                <p class="text-sm text-slate-300 mt-4">Phòng đã đủ người.</p>
            @endif
        </aside>
    </div>

    @if($myParticipant)
        <section class="bg-emerald-50 border border-emerald-200 rounded-2xl p-6 mt-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p class="text-xs uppercase tracking-wide font-bold text-emerald-700">Khoản chia của bạn</p>
                    <p class="text-2xl font-extrabold text-emerald-900 mt-1">{{ number_format($myParticipant->amount_due, 0, ',', '.') }}đ</p>
                    @if($myParticipant->vietqr_content)
                        <p class="text-xs text-emerald-800 mt-2">Nội dung chuyển khoản: <strong>{{ $myParticipant->vietqr_content }}</strong></p>
                    @endif
                </div>

                @if((float) $myParticipant->amount_due <= 0)
                    <span class="px-4 py-2 rounded-xl bg-white text-emerald-700 text-sm font-bold">Kèo miễn phí</span>
                @elseif($myParticipant->deposit_status === 'paid')
                    <span class="px-4 py-2 rounded-xl bg-white text-emerald-700 text-sm font-bold">Đã thanh toán</span>
                @elseif($myParticipant->vietqr_url)
                    <a href="{{ $myParticipant->vietqr_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">
                        Mở mã VietQR Pro
                    </a>
                @elseif($vietQrReady)
                    <form method="POST" action="{{ route('matchmaking.vietqr', $matchPost) }}">
                        @csrf
                        <button class="px-5 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">Tạo mã VietQR Pro</button>
                    </form>
                @else
                    <p class="max-w-sm text-xs text-amber-800 bg-white rounded-xl p-3">VietQR Pro chưa được cấu hình. Cần điền thông tin API và tài khoản nhận tiền trong file môi trường.</p>
                @endif
            </div>
            <p class="text-[11px] text-emerald-800 mt-4">Mỗi người có mã đơn và nội dung chuyển khoản riêng để đối soát khoản chia.</p>
        </section>
    @endif
</section>
@endsection
