<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('match_posts', function (Blueprint $table) {
            $table->decimal('total_cost', 12, 2)->default(0)->after('players_needed');
        });

        Schema::table('match_participants', function (Blueprint $table) {
            $table->decimal('amount_due', 12, 2)->default(0)->after('deposit_status');
            $table->string('payment_order_id', 13)->nullable()->unique()->after('amount_due');
            $table->string('vietqr_content', 23)->nullable()->after('payment_order_id');
            $table->text('vietqr_url')->nullable()->after('vietqr_content');
        });

        DB::table('match_posts')->update([
            'total_cost' => DB::raw('ROUND(fee_per_player * players_needed, 0)'),
        ]);

        DB::table('match_participants')->orderBy('id')->chunkById(500, function ($participants) {
            foreach ($participants as $participant) {
                $matchPost = DB::table('match_posts')->where('id', $participant->match_post_id)->first();
                if (! $matchPost) continue;

                DB::table('match_participants')->where('id', $participant->id)->update([
                    'amount_due' => round((float) $matchPost->fee_per_player),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('match_participants', function (Blueprint $table) {
            $table->dropUnique(['payment_order_id']);
            $table->dropColumn(['amount_due', 'payment_order_id', 'vietqr_content', 'vietqr_url']);
        });

        Schema::table('match_posts', function (Blueprint $table) {
            $table->dropColumn('total_cost');
        });
    }
};
