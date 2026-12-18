@extends('layouts.admin')
@section('page_title', 'Nội dung và banner')
@section('content')
<a class="inline-block rounded bg-blue-700 px-4 py-2 text-white" href="{{ route('admin.content.create') }}">Thêm nội dung</a>
<div class="mt-4 divide-y rounded bg-white">
@forelse($posts as $post)
    <article class="flex items-center justify-between gap-3 p-4">
        <div><b>{{ $post->title }}</b><p>{{ App\Models\Post::KINDS[$post->kind] }} · {{ !$post->is_published ? 'Đã ẩn' : ($post->published_at?->isFuture() ? 'Chờ lịch đăng' : 'Đang hiển thị') }}</p></div>
        <a href="{{ route('admin.content.edit', $post) }}" class="text-blue-700">Chỉnh sửa</a>
    </article>
@empty
    <p class="p-4">Chưa có nội dung.</p>
@endforelse
</div>
{{ $posts->links() }}
@endsection
