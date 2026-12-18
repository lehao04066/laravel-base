<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('subject');
            $table->string('greeting');
            $table->text('body');
            $table->string('action_label')->default('Xem đơn đặt sân');
            $table->text('sms_body')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('notification_templates')->insert([
            ['key' => 'booking_confirmation', 'name' => 'Xác nhận đặt sân', 'subject' => 'Xác nhận đặt sân tại {venue}', 'greeting' => 'Xin chào {customer}', 'body' => 'Đơn {booking_code} bắt đầu lúc {start_time} tại {venue}.', 'action_label' => 'Xem đơn đặt sân', 'sms_body' => 'GoSport: Don {booking_code} tai {venue}, bat dau {start_time}.', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'booking_reminder', 'name' => 'Nhắc lịch chơi', 'subject' => 'Nhắc lịch chơi tại {venue}', 'greeting' => 'Xin chào {customer}', 'body' => 'Đơn {booking_code} bắt đầu lúc {start_time} tại {venue}.', 'action_label' => 'Xem đơn đặt sân', 'sms_body' => 'GoSport nhac: Don {booking_code} tai {venue}, bat dau {start_time}.', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_templates');
    }
};
