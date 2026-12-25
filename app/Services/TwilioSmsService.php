<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class TwilioSmsService
{
    public function send(string $phone, string $body, ?string $reference = null): bool
    {
        $config = config('services.twilio');
        if (! ($config['enabled'] ?? false)) {
            return false;
        }

        $sid = (string) ($config['account_sid'] ?? '');
        $token = (string) ($config['auth_token'] ?? '');
        $messagingService = (string) ($config['messaging_service_sid'] ?? '');
        $from = (string) ($config['from'] ?? '');
        if ($sid === '' || $token === '' || ($messagingService === '' && $from === '')) {
            throw new RuntimeException('Dịch vụ SMS Twilio đã bật nhưng chưa cấu hình đầy đủ tài khoản hoặc người gửi.');
        }

        $to = $this->toE164($phone);
        $payload = ['To' => $to, 'Body' => trim($body)];
        if ($messagingService !== '') {
            $payload['MessagingServiceSid'] = $messagingService;
        } else {
            $payload['From'] = $from;
        }

        $response = Http::asForm()->withBasicAuth($sid, $token)->timeout(12)->post(
            rtrim((string) $config['base_url'], '/').'/Accounts/'.rawurlencode($sid).'/Messages.json',
            $payload
        );
        if (! $response->successful()) {
            Log::warning('Twilio SMS delivery failed.', [
                'reference' => $reference,
                'http_status' => $response->status(),
                'provider_code' => $response->json('code'),
            ]);

            return false;
        }

        Log::info('Twilio accepted an SMS notification.', [
            'reference' => $reference,
            'provider_message_id' => $response->json('sid'),
            'provider_status' => $response->json('status'),
        ]);

        return true;
    }

    private function toE164(string $phone): string
    {
        $value = preg_replace('/[\s().-]+/', '', trim($phone));
        if (str_starts_with($value, '00')) {
            $value = '+'.substr($value, 2);
        } elseif (preg_match('/^0\d{9,10}$/', $value)) {
            $value = '+84'.substr($value, 1);
        }

        if (! preg_match('/^\+[1-9]\d{7,14}$/', $value)) {
            throw new RuntimeException('SMS destination phone number is not a valid E.164 number.');
        }

        return $value;
    }
}
