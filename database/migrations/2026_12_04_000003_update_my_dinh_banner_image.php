<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEW_FEATURED = 'https://images.unsplash.com/photo-1783266555186-c9e843029d3d?w=1200&auto=format&fit=crop&q=85';
    private const NEW_GALLERY = '["https:\/\/images.unsplash.com\/photo-1783266555186-c9e843029d3d?w=800&auto=format&fit=crop&q=85"]';
    private const PREVIOUS_FEATURED = 'https://images.unsplash.com/photo-1770085057829-97e7a45e1916?w=1200&auto=format&fit=crop&q=85';
    private const PREVIOUS_GALLERY = '["https:\/\/images.unsplash.com\/photo-1770085057829-97e7a45e1916?w=800&auto=format&fit=crop&q=85"]';

    public function up(): void
    {
        DB::table('venues')->where('slug', 'gosport-premium-my-dinh')->update([
            'featured_image' => self::NEW_FEATURED,
            'gallery' => self::NEW_GALLERY,
        ]);
    }

    public function down(): void
    {
        DB::table('venues')->where('slug', 'gosport-premium-my-dinh')->update([
            'featured_image' => self::PREVIOUS_FEATURED,
            'gallery' => self::PREVIOUS_GALLERY,
        ]);
    }
};
