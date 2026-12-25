<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Post extends Model
{
    public const KINDS = [
        'news' => 'Tin tức',
        'banner' => 'Banner',
        'about' => 'Giới thiệu',
        'faq' => 'FAQ',
        'terms' => 'Điều khoản sử dụng',
        'support_policy' => 'Chính sách chăm sóc khách hàng',
    ];

    public function scopePublished($query)
    {
        return $query->where('is_published', true)->where(fn ($dates) => $dates->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    protected $fillable = [
        'kind', 'title', 'slug', 'post_category_id', 'summary', 'content',
        'thumbnail', 'is_published', 'published_at',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'post_category_id');
    }
}
