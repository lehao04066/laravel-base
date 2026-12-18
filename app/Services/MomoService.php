<?php

namespace App\Services;

use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MomoService
{
    public function __construct(private readonly GatewaySettlementService $settlement) {}

    public function createPaymentUrl(PaymentTransaction $payment): string
    {
        $config = config('services.momo');
        foreach (['partner_code', 'access_key', 'secret_key', 'endpoint'] as $key) {
            if (blank($config[$key] ?? null)) {
                throw new RuntimeException('Thiếu cấu hình MoMo: '.strtoupper($key).'.');
            }
        }
        if ($payment->gateway !== 'momo' || $payment->status !== 'pending') {
            throw new RuntimeException('Giao dịch MoMo không còn ở trạng thái chờ thanh toán.');
        }
        $amount = (int) round((float) $payment->amount);
        if ($amount < 1000 || $amount > 50000000 || (float) $payment->amount !== (float) $amount) {
            throw new RuntimeException('MoMo chỉ nhận khoản thanh toán nguyên VND từ 1.000 đến 50.000.000 đ.');
        }

        $request = [
            'partnerCode' => (string) $config['partner_code'],
            'partnerName' => (string) ($config['partner_name'] ?? 'GoSport'),
            'requestId' => (string) $payment->transaction_code,
            'orderId' => (string) $payment->transaction_code,
            'amount' => $amount,
            'orderInfo' => 'Thanh toán GoSport '.$payment->transaction_code,
            'redirectUrl' => (string) ($config['return_url'] ?: route('momo.return')),
            'ipnUrl' => (string) ($config['ipn_url'] ?: route('momo.ipn')),
            'requestType' => 'captureWallet',
            'extraData' => '',
            'lang' => 'vi',
        ];
        if (filled($config['store_id'] ?? null)) {
            $request['storeId'] = (string) $config['store_id'];
        }
        $request['signature'] = $this->sign($request, (string) $config['access_key'], (string) $config['secret_key']);

        $response = Http::acceptJson()->asJson()->timeout(15)->post((string) $config['endpoint'], $request)->throw()->json();
        if ((int) ($response['resultCode'] ?? -1) !== 0
            || (string) ($response['partnerCode'] ?? '') !== (string) $config['partner_code']
            || (string) ($response['requestId'] ?? '') !== (string) $payment->transaction_code
            || (string) ($response['orderId'] ?? '') !== (string) $payment->transaction_code
            || blank($response['signature'] ?? null)
            || ! hash_equals($this->signCreateResponse($response, (string) $config['access_key'], (string) $config['secret_key']), (string) $response['signature'])
            || ! $this->trustedPaymentUrl((string) ($response['payUrl'] ?? ''))) {
            throw new RuntimeException('MoMo chưa tạo được liên kết thanh toán hợp lệ. Vui lòng thử lại.');
        }

        $payment->update(['gateway_response' => array_merge($payment->gateway_response ?? [], ['momo_create' => $response])]);

        return $response['payUrl'];
    }

    public function processIpn(array $payload, ?string $ip): bool
    {
        $config = config('services.momo');
        $received = (string) ($payload['signature'] ?? '');
        if (blank($config['access_key'] ?? null) || blank($config['secret_key'] ?? null) || $received === '') {
            return false;
        }
        $expected = $this->sign($payload, (string) $config['access_key'], (string) $config['secret_key'], true);
        if (! hash_equals($expected, $received)
            || (string) ($payload['partnerCode'] ?? '') !== (string) $config['partner_code']) {
            return false;
        }

        $transactionCode = (string) ($payload['orderId'] ?? '');
        $payment = PaymentTransaction::query()->where('gateway', 'momo')->where('transaction_code', $transactionCode)->first();
        if (! $payment
            || (string) ($payload['requestId'] ?? '') !== (string) $payment->transaction_code
            || (int) ($payload['amount'] ?? -1) !== (int) round((float) $payment->amount)) {
            return false;
        }

        return $this->settlement->apply(
            $payment,
            (int) ($payload['resultCode'] ?? -1) === 0,
            $payload,
            isset($payload['transId']) ? (string) $payload['transId'] : null,
            'momo_ipn_received',
            $ip
        );
    }

    public function verifyReturn(array $payload): bool
    {
        $config = config('services.momo');
        if (blank($config['access_key'] ?? null) || blank($config['secret_key'] ?? null) || blank($payload['signature'] ?? null)) {
            return false;
        }

        return hash_equals(
            $this->sign($payload, (string) $config['access_key'], (string) $config['secret_key'], true),
            (string) $payload['signature']
        );
    }

    public function ipnAcknowledgement(bool $accepted): array
    {
        $config = config('services.momo');
        $response = [
            'partnerCode' => (string) ($config['partner_code'] ?? ''),
            'requestId' => (string) request()->input('requestId', ''),
            'orderId' => (string) request()->input('orderId', ''),
            'resultCode' => $accepted ? 0 : 1,
            'message' => $accepted ? 'Success' : 'Invalid or unmatched callback',
            'responseTime' => now('Asia/Ho_Chi_Minh')->valueOf(),
            'extraData' => (string) request()->input('extraData', ''),
        ];
        $signingData = 'accessKey='.(string) ($config['access_key'] ?? '')
            .'&extraData='.$response['extraData']
            .'&message='.$response['message']
            .'&orderId='.$response['orderId']
            .'&partnerCode='.$response['partnerCode']
            .'&requestId='.$response['requestId']
            .'&responseTime='.$response['responseTime']
            .'&resultCode='.$response['resultCode'];
        $response['signature'] = hash_hmac('sha256', $signingData, (string) ($config['secret_key'] ?? ''));

        return $response;
    }

    private function sign(array $payload, string $accessKey, string $secret, bool $result = false): string
    {
        $fields = $result
            ? ['accessKey','amount','extraData','message','orderId','orderInfo','orderType','partnerCode','payType','requestId','responseTime','resultCode','transId']
            : ['accessKey','amount','extraData','ipnUrl','orderId','orderInfo','partnerCode','redirectUrl','requestId','requestType'];
        $parts = ['accessKey='.$accessKey];
        foreach (array_slice($fields, 1) as $field) {
            $camel = lcfirst(str_replace(' ', '', ucwords(str_replace(['_', '-'], ' ', $field))));
            $parts[] = $field.'='.(string) ($payload[$camel] ?? '');
        }

        return hash_hmac('sha256', implode('&', $parts), $secret);
    }

    private function signCreateResponse(array $payload, string $accessKey, string $secret): string
    {
        $fields = ['amount', 'message', 'orderId', 'partnerCode', 'payUrl', 'requestId', 'responseTime', 'resultCode'];
        $parts = ['accessKey='.$accessKey];
        foreach ($fields as $field) {
            $parts[] = $field.'='.(string) ($payload[$field] ?? '');
        }

        return hash_hmac('sha256', implode('&', $parts), $secret);
    }

    private function trustedPaymentUrl(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        return parse_url($url, PHP_URL_SCHEME) === 'https'
            && in_array($host, ['test-payment.momo.vn', 'payment.momo.vn'], true);
    }
}
