<?php

namespace App\Services;

use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ZaloPayService
{
    public function __construct(private readonly GatewaySettlementService $settlement) {}

    public function createPaymentUrl(PaymentTransaction $payment, string $ip): string
    {
        $config = config('services.zalopay');
        foreach (['app_id', 'key1', 'key2', 'base_url'] as $key) {
            if (blank($config[$key] ?? null)) {
                throw new RuntimeException('Thiếu cấu hình ZaloPay: '.strtoupper($key).'.');
            }
        }
        if ($payment->gateway !== 'zalopay' || $payment->status !== 'pending') {
            throw new RuntimeException('Giao dịch ZaloPay không còn ở trạng thái chờ thanh toán.');
        }
        $amount = (int) round((float) $payment->amount);
        if ($amount <= 0 || (float) $payment->amount !== (float) $amount) {
            throw new RuntimeException('Số tiền thanh toán ZaloPay phải là số nguyên VND lớn hơn 0.');
        }

        $appTime = now('Asia/Ho_Chi_Minh')->valueOf();
        $appTransactionId = now('Asia/Ho_Chi_Minh')->format('ymd').'_'.$payment->id;
        $embed = json_encode(['redirecturl' => route('zalopay.return')], JSON_UNESCAPED_SLASHES);
        $items = '[]';
        $appUser = 'gosport-'.$payment->user_id;
        $appId = (int) $config['app_id'];
        $macInput = implode('|', [$appId, $appTransactionId, $appUser, $amount, $appTime, $embed, $items]);
        $body = [
            'app_id' => $appId,
            'app_user' => $appUser,
            'app_trans_id' => $appTransactionId,
            'app_time' => $appTime,
            'expire_duration_seconds' => min(2592000, max(300, (int) config('booking.payment_hold_minutes', 3) * 60)),
            'amount' => $amount,
            'description' => 'Thanh toán GoSport '.$payment->transaction_code,
            'callback_url' => route('zalopay.callback'),
            'item' => $items,
            'embed_data' => $embed,
            'mac' => hash_hmac('sha256', $macInput, (string) $config['key1']),
            'bank_code' => '',
            'title' => 'GoSport',
            'currency' => 'VND',
            'userIP' => $ip,
        ];

        $payment->update([
            'transaction_code' => $appTransactionId,
            'gateway_response' => array_merge($payment->gateway_response ?? [], ['zalopay_request' => $body]),
        ]);

        $response = Http::acceptJson()->asJson()->timeout(15)
            ->post(rtrim((string) $config['base_url'], '/').'/v2/create', $body)->throw()->json();
        $orderUrl = (string) ($response['order_url'] ?? '');
        if ((int) ($response['return_code'] ?? 0) !== 1 || ! $this->trustedPaymentUrl($orderUrl)) {
            throw new RuntimeException('ZaloPay chưa tạo được liên kết thanh toán hợp lệ. Vui lòng thử lại.');
        }

        $payment->update(['gateway_response' => array_merge($payment->gateway_response ?? [], ['zalopay_create' => $response])]);

        return $orderUrl;
    }

    public function processCallback(array $payload, ?string $ip): bool
    {
        $config = config('services.zalopay');
        $dataString = (string) ($payload['data'] ?? '');
        $receivedMac = (string) ($payload['mac'] ?? '');
        if ($dataString === '' || $receivedMac === '' || blank($config['key2'] ?? null)
            || ! hash_equals(hash_hmac('sha256', $dataString, (string) $config['key2']), $receivedMac)) {
            return false;
        }
        $data = json_decode($dataString, true);
        if (! is_array($data) || (int) ($payload['type'] ?? 0) !== 1
            || (int) ($data['app_id'] ?? 0) !== (int) $config['app_id']) {
            return false;
        }

        $payment = PaymentTransaction::query()->where('gateway', 'zalopay')
            ->where('transaction_code', (string) ($data['app_trans_id'] ?? ''))->first();
        if (! $payment || (int) ($data['amount'] ?? -1) !== (int) round((float) $payment->amount)) {
            return false;
        }

        return $this->settlement->apply(
            $payment,
            true,
            $payload,
            isset($data['zp_trans_id']) ? (string) $data['zp_trans_id'] : null,
            'zalopay_callback_received',
            $ip
        );
    }

    private function trustedPaymentUrl(string $url): bool
    {
        $host = (string) parse_url($url, PHP_URL_HOST);

        return parse_url($url, PHP_URL_SCHEME) === 'https'
            && ($host === 'zalopay.vn' || str_ends_with($host, '.zalopay.vn'));
    }
}
