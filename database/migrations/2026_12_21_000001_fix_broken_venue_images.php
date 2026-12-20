<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const BROKEN = 'photo-1511067007772-9da29974ce44';
    private const FALLBACK = 'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?w=1200&auto=format&fit=crop&q=80';

    public function up(): void
    {
        DB::table('venues')->where('featured_image', 'like', '%'.self::BROKEN.'%')
            ->update(['featured_image' => self::FALLBACK]);

        DB::table('venues')->where('gallery', 'like', '%'.self::BROKEN.'%')
            ->orderBy('id')->chunkById(100, function ($venues): void {
                foreach ($venues as $venue) {
                    $gallery = json_decode($venue->gallery, true);
                    if (! is_array($gallery)) {
                        continue;
                    }
                    $gallery = array_values(array_filter($gallery, fn ($image) => ! is_string($image) || ! str_contains($image, self::BROKEN)));
                    DB::table('venues')->where('id', $venue->id)->update([
                        'gallery' => json_encode($gallery, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Không khôi phục đường dẫn ảnh đã hỏng.
    }
};
