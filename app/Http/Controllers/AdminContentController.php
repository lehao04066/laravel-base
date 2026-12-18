<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminContentController extends Controller
{
    public function index()
    {
        $this->authorizeSuperAdmin();
        return view('admin.content.index', ['posts' => Post::latest('id')->paginate(20)]);
    }

    public function edit(?Post $post = null)
    {
        $this->authorizeSuperAdmin();
        return view('admin.content.form', ['post' => $post ?? new Post, 'categories' => PostCategory::orderBy('name')->get()]);
    }

    public function save(Request $request, ?Post $post = null)
    {
        $this->authorizeSuperAdmin();
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Post::KINDS))],
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string|max:4000',
            'content' => 'required|string',
            'thumbnail' => ['nullable','url:http,https','max:255','required_if:kind,banner'],
            'post_category_id' => 'nullable|integer|exists:post_categories,id',
            'is_published' => 'nullable|boolean',
            'published_at' => 'nullable|date',
        ]);
        $post ??= new Post(['slug' => Str::slug(Str::limit($data['title'], 160, '')).'-'.Str::ulid()]);
        $data['is_published'] = $request->boolean('is_published');
        $post->fill($data)->save();
        return redirect()->route('admin.content.index')->with('success', 'Đã lưu nội dung.');
    }
}
