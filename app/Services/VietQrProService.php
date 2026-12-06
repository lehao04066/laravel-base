<?php

namespace App\Services;

use App\Models\MatchParticipant;
use App\Models\MatchPost;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class VietQrProService
{
    public function createPaymentUrl(MatchPost $matchPost, MatchParticipant $participant): array
    {
        $amount = (int) round((float) $participant->amount_due);
        if ($amount < 1) {
            throw new RuntimeException('Kèo này chưa có khoản phí cần thanh toán.');
        }

        $environment = config('services.vietqr.pro.environment', 'dev');
        $baseUrl = $environment === 'production'
            ? 'https://api.vietqr.org'
            : 'https://dev.vietqr.org';
        $username = (string) config('services.vietqr.pro.username');
        $password = (string) config('services.vietqr.pro.password');
        $bankCode = (string) config('services.vietqr.pro.bank_code');
        $bankAccount = (string) config('services.vietqr.account_no');
        $accountName = $this->plainAccountName((string) config('services.vietqr.account_name'));

        if ($username === '' || $password === '' || $bankCode === '' || $bankAccount === '' || $accountName === '') {
            throw new RuntimeException('VietQR Pro chưa được cấu hình đầy đủ thông tin kết nối và tài khoản nhận tiền.');
        }

        $orderId = $participant->payment_order_id ?: 'G'.Str::upper(Str::random(12));
        $content = $participant->vietqr_content ?: 'GS'.$orderId;
        if (mb_strlen($content) > 23) {
            throw new RuntimeException('Nội dung VietQR vượt quá độ dài cho phép.');
        }

        $token = $this->accessToken($baseUrl, $username, $password);
        $response = Http::acceptJson()
            ->withToken($token)
            ->timeout(20)
            ->post($baseUrl.'/vqr/api/qr/generate-customer', [
                'bankCode' => $bankCode,
                'bankAccount' => $bankAccount,
                'userBankName' => $accountName,
                'content' => $content,
                'qrType' => 0,
                'amount' => $amount,
                'orderId' => $orderId,
                'transType' => 'C',
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('VietQR Pro không tạo được mã thanh toán. Vui lòng thử lại sau.');
        }

        $result = $response->json();
        $qrLink = is_array($result) ? ($result['qrLink'] ?? null) : null;
        if (! is_string($qrLink) || parse_url($qrLink, PHP_URL_SCHEME) !== 'https'
            || parse_url($qrLink, PHP_URL_HOST) !== 'pro.vietqr.vn') {
            throw new RuntimeException('VietQR Pro trả về liên kết mã thanh toán không hợp lệ.');
        }

        return [
            'payment_order_id' => $orderId,
            'vietqr_content' => $content,
            'vietqr_url' => $qrLink,
            'amount' => $amount,
            'match_title' => $matchPost->title,
        ];
    }

    private function accessToken(string $baseUrl, string $username, string $password): string
    {
        $cacheKey = 'vietqr_pro_access_token_'.hash('sha256', $baseUrl.'|'.$username);
        $cachedToken = Cache::get($cacheKey);
        if (is_string($cachedToken) && $cachedToken !== '') {
            return $cachedToken;
        }

        $response = Http::acceptJson()
            ->withBasicAuth($username, $password)
            ->timeout(15)
            ->post($baseUrl.'/vqr/api/token_generate');

        $token = $response->json('access_token');
        if (! $response->successful() || ! is_string($token) || $token === '') {
            throw new RuntimeException('Không xác thực được kết nối VietQR Pro. Vui lòng kiểm tra cấu hình API.');
        }

        $expiresIn = max(60, (int) $response->json('expires_in', 300) - 30);
        Cache::put($cacheKey, $token, now()->addSeconds($expiresIn));

        return $token;
    }

    private function plainAccountName(string $accountName): string
    {
        $accountName = Str::ascii(mb_strtoupper(trim($accountName)));
        $accountName = preg_replace('/[^A-Z0-9 ]/', '', $accountName) ?? '';

        return trim(preg_replace('/\s+/', ' ', $accountName) ?? '');
    }
}
