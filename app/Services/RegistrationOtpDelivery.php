<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class RegistrationOtpDelivery
{
    public function send(string $channel, string $destination, string $code): void
    {
        if ($channel === 'email') {
            $this->sendEmail($destination, $code);

            return;
        }

        $this->sendSms($destination, $code);
    }

    private function sendEmail(string $email, string $code): void
    {
        if (config('mail.default') === 'log') {
            throw new RuntimeException('Ứng dụng chưa cấu hình gửi email thật. Hãy cấu hình MAIL_MAILER trong .env.');
        }

        Mail::raw(
            'Mã OTP đăng ký GoSport của bạn là '.$code.'. Mã có hiệu lực trong 3 phút và chỉ sử dụng được một lần.',
            function ($message) use ($email): void {
                $message->to($email)->subject('Mã xác thực đăng ký GoSport');
            }
        );
    }

    private function sendSms(string $phone, string $code): void
    {
        $accountSid = (string) config('services.twilio.account_sid');
        $authToken = (string) config('services.twilio.auth_token');
        $from = (string) config('services.twilio.from');
        $messagingServiceSid = (string) config('services.twilio.messaging_service_sid');

        if ($accountSid === '' || $authToken === '' || ($from === '' && $messagingServiceSid === '')) {
            throw new RuntimeException('Chưa cấu hình dịch vụ SMS OTP. Hãy cấu hình thông tin Twilio trong .env.');
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $to = str_starts_with($digits, '0')
            ? '+84'.substr($digits, 1)
            : (str_starts_with($digits, '84') ? '+'.$digits : '');
        if ($to === '') {
            throw new RuntimeException('Số điện thoại không đúng định dạng để gửi OTP.');
        }

        $payload = [
            'To' => $to,
            'Body' => 'Ma OTP dang ky GoSport: '.$code.'. Ma co hieu luc trong 3 phut va chi dung mot lan.',
        ];
        if ($messagingServiceSid !== '') {
            $payload['MessagingServiceSid'] = $messagingServiceSid;
        } else {
            $payload['From'] = $from;
        }

        $response = Http::withBasicAuth($accountSid, $authToken)
            ->asForm()
            ->timeout(10)
            ->post('https://api.twilio.com/2010-04-01/Accounts/'.rawurlencode($accountSid).'/Messages.json', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Không gửi được SMS OTP. Hãy kiểm tra cấu hình Twilio và số điện thoại nhận.');
        }
    }
}
