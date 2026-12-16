<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class TestMailConfiguration extends Command
{
    protected $signature = 'mail:test {email : Địa chỉ email nhận thư kiểm tra}';

    protected $description = 'Gửi email kiểm tra cấu hình SMTP của ứng dụng.';

    public function handle(): int
    {
        $recipient = (string) $this->argument('email');
        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $this->error('Địa chỉ email không hợp lệ.');

            return self::INVALID;
        }

        $mailer = (string) config('mail.default');
        if ($mailer === 'log' || $mailer === 'array') {
            $this->error("MAIL_MAILER hiện là '{$mailer}', thư sẽ không được gửi ra email thật. Hãy cấu hình SMTP trong .env rồi chạy php artisan config:clear.");

            return self::FAILURE;
        }

        try {
            Mail::raw('Đây là email kiểm tra cấu hình gửi thư của GoSport.', function ($message) use ($recipient): void {
                $message->to($recipient)->subject('Kiểm tra gửi email GoSport');
            });
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Gửi email thất bại: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Đã gửi email kiểm tra tới {$recipient}. Hãy kiểm tra cả thư mục Spam.");

        return self::SUCCESS;
    }
}
