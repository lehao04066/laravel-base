<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminCustomerCarePolicyController extends Controller
{
    public function edit(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Bạn không có quyền quản lý chính sách chăm sóc khách hàng.');

        $policy = Post::query()
            ->where('kind', 'support_policy')
            ->latest('id')
            ->first() ?? new Post(['kind' => 'support_policy']);

        return view('admin.customer-care-policy', compact('policy'));
    }

    public function update(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Bạn không có quyền quản lý chính sách chăm sóc khách hàng.');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:4000'],
            'content' => ['required', 'string'],
            'published_at' => ['nullable', 'date'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $policy = Post::query()
            ->where('kind', 'support_policy')
            ->latest('id')
            ->first();

        if (! $policy) {
            $policy = new Post([
                'kind' => 'support_policy',
                'slug' => Str::slug(Str::limit($data['title'], 160, '')).'-'.Str::ulid(),
            ]);
        }

        $policy->fill([
            ...$data,
            'is_published' => $request->boolean('is_published'),
        ])->save();

        return redirect()->route('admin.customer-care-policy.edit')->with('success', 'Đã lưu chính sách chăm sóc khách hàng.');
    }
}
