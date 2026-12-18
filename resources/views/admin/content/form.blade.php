@extends('layouts.admin')
@section('page_title', $post->exists ? 'Chỉnh sửa nội dung' : 'Thêm nội dung')
@section('content')
<form class="grid max-w-3xl gap-4 rounded bg-white p-6" method="post" action="{{ $post->exists ? route('admin.content.update', $post) : route('admin.content.store') }}">
    @csrf
    @if($post->exists) @method('PUT') @endif
    @foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
    <label>Loại nội dung <select name="kind">@foreach(App\Models\Post::KINDS as $key => $label)<option value="{{ $key }}" @selected(old('kind',$post->kind) === $key)>{{ $label }}</option>@endforeach</select></label>
    <label>Tiêu đề <input class="block w-full rounded border p-2" name="title" value="{{ old('title',$post->title) }}" required maxlength="255"></label>
    <label>Chuyên mục <select name="post_category_id"><option value="">Chưa phân loại</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('post_category_id',$post->post_category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
    <label>Ảnh (URL) <input class="block w-full rounded border p-2" type="url" name="thumbnail" value="{{ old('thumbnail',$post->thumbnail) }}"></label>
    <label>Tóm tắt <textarea class="block w-full rounded border p-2" name="summary">{{ old('summary',$post->summary) }}</textarea></label>
    <label>Nội dung <textarea class="block w-full rounded border p-2" name="content" rows="8" required>{{ old('content',$post->content) }}</textarea></label>
    <label>Giờ đăng <input type="datetime-local" name="published_at" value="{{ old('published_at',$post->published_at?->format('Y-m-d\TH:i')) }}"></label>
    <label><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $errors->any() ? false : $post->is_published))> Hiển thị cho khách</label>
    <button class="rounded bg-blue-700 px-4 py-2 text-white">Lưu nội dung</button>
</form>
@endsection
