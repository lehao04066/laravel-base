@extends('layouts.main')
@section('title', 'Thông báo')
@section('content')
<section class="mx-auto max-w-3xl space-y-4 p-4">
    <h1 class="text-2xl font-bold">Trung tâm thông báo</h1>
    <div class="flex flex-wrap gap-3" aria-label="Thống kê thông báo">
        <span class="rounded-full bg-blue-100 px-4 py-2 text-sm font-semibold text-blue-800">{{ $unread }} chưa đọc</span>
        <span class="rounded-full bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-700">{{ $read }} đã đọc</span>
    </div>
    @if($unread)
        <form method="post" action="{{ route('inbox.read') }}">@csrf
            <button class="rounded bg-blue-700 px-4 py-2 text-white">Đánh dấu tất cả đã đọc</button>
        </form>
    @endif
    @forelse($notifications as $item)
        <article class="rounded border p-4 {{ $item->read_at ? 'border-slate-200 bg-white' : 'border-blue-200 bg-blue-50' }}">
            @if(($item->data['event'] ?? null) === 'booking_confirmed' && !empty($item->data['booking_id']))
                <form method="post" action="{{ route('inbox.open', $item->id) }}">@csrf
                    <button type="submit" class="block w-full rounded text-left hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-blue-600">
                        <span @class(['block', 'font-semibold' => !$item->read_at])>{{ $item->data['message'] ?? '' }}</span>
                        <span class="mt-2 block text-sm font-medium text-blue-700">Xem chi tiết đơn</span>
                    </button>
                </form>
            @else
                <p @class(['font-semibold' => !$item->read_at])>{{ $item->data['message'] ?? '' }}</p>
            @endif
            <div class="mt-2 flex items-center gap-3 text-xs text-slate-600">
                <time datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->format('H:i d/m/Y') }}</time>
                <span>{{ $item->read_at ? 'Đã đọc' : 'Chưa đọc' }}</span>
            </div>
        </article>
    @empty
        <p>Bạn chưa có thông báo.</p>
    @endforelse
    {{ $notifications->links() }}
</section>
@endsection
