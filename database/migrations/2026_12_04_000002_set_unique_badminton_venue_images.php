<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const MY_DINH_FEATURED = 'https://images.unsplash.com/photo-1770085057829-97e7a45e1916?w=1200&auto=format&fit=crop&q=85';
    private const MY_DINH_GALLERY = '["https:\/\/images.unsplash.com\/photo-1770085057829-97e7a45e1916?w=800&auto=format&fit=crop&q=85"]';
    private const THANH_XUAN_FEATURED = 'https://images.unsplash.com/photo-1786092512109-4b80b726a8d9?w=1200&auto=format&fit=crop&q=85';
    private const THANH_XUAN_GALLERY = '["https:\/\/images.unsplash.com\/photo-1786092512109-4b80b726a8d9?w=800&auto=format&fit=crop&q=85"]';

    public function up(): void
    {
        DB::table('venues')->where('slug', 'gosport-premium-my-dinh')->update([
            'featured_image' => self::MY_DINH_FEATURED,
            'gallery' => self::MY_DINH_GALLERY,
        ]);

        DB::table('venues')->where('slug', 'gosport-star-thanh-xuan')->update([
            'featured_image' => self::THANH_XUAN_FEATURED,
            'gallery' => self::THANH_XUAN_GALLERY,
        ]);
    }

    public function down(): void
    {
        DB::table('venues')->where('slug', 'gosport-premium-my-dinh')->update([
            'featured_image' => 'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?w=1200&auto=format&fit=crop&q=80',
            'gallery' => '["https:\/\/images.unsplash.com\/photo-1626224583764-f87db24ac4ea?w=800&auto=format&fit=crop&q=80"]',
        ]);

        DB::table('venues')->where('slug', 'gosport-star-thanh-xuan')->update([
            'featured_image' => 'https://images.unsplash.com/photo-1511067007772-9da29974ce44?w=1200&auto=format&fit=crop&q=80',
            'gallery' => null,
        ]);
    }
};
