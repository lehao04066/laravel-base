<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const BADMINTON_FEATURED = 'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?w=1200&auto=format&fit=crop&q=80';
    private const BADMINTON_GALLERY = '["https:\/\/images.unsplash.com\/photo-1626224583764-f87db24ac4ea?w=800&auto=format&fit=crop&q=80"]';
    private const OLD_BASKETBALL_FEATURED = 'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=1200&auto=format&fit=crop&q=80';
    private const OLD_BASKETBALL_GALLERY = '["https:\/\/images.unsplash.com\/photo-1546519638-68e109498ffc?w=800&auto=format&fit=crop&q=80"]';

    public function up(): void
    {
        DB::table('venues')->where('slug', 'gosport-premium-my-dinh')->update([
            'featured_image' => self::BADMINTON_FEATURED,
            'gallery' => self::BADMINTON_GALLERY,
        ]);
    }

    public function down(): void
    {
        DB::table('venues')->where('slug', 'gosport-premium-my-dinh')->update([
            'featured_image' => self::OLD_BASKETBALL_FEATURED,
            'gallery' => self::OLD_BASKETBALL_GALLERY,
        ]);
    }
};
