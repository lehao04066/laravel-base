@extends('layouts.main')
@section('title', 'Thông báo')
@section('content')
<section class="mx-auto max-w-3xl space-y-4 p-4">
    <h1 class="text-2xl font-bold">Thông báo ({{ $unread }} chưa đọc)</h1>
    @if($unread)
        <form method="post" action="{{ route('inbox.read') }}">@csrf
            <button class="rounded bg-blue-700 px-4 py-2 text-white">Đánh dấu tất cả đã đọc</button>
        </form>
    @endif
    @forelse($notifications as $item)
        <article class="rounded border p-4">
            <p @class(['font-semibold' => !$item->read_at])>{{ $item->data['message'] ?? '' }}</p>
            <time>{{ $item->created_at->format('H:i d/m/Y') }}</time>
        </article>
    @empty
        <p>Bạn chưa có thông báo.</p>
    @endforelse
    {{ $notifications->links() }}
</section>
@endsection
