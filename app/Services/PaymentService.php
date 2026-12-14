<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Support\Str;

/**
 * Hỗ trợ VNPay Sandbox (HMAC-SHA512), VietQR (chuyển khoản ngân hàng),
 * và tự động fallback sang chế độ giả lập khi chưa cấu hình khóa trong .env.
 */
class PaymentService
{
    public function isVnpayConfigured(): bool
    {
        return filled(config('services.vnpay.tmn_code'))
            && filled(config('services.vnpay.hash_secret'));
    }

    public function isVietQrConfigured(): bool
    {
        return filled(config('services.vietqr.bank_id'))
            && filled(config('services.vietqr.account_no'));
    }

    public function pay(Order $order): bool
    {
        $method = PaymentMethod::tryFrom((string) $order->PaymentMethod);

        if ($method === null || ! $method->isOnline()) {
            return false;
        }

        // Nếu cổng thật đã được cấu hình, không tự đánh dấu Paid — chờ callback VNPay hoặc Admin xác nhận VietQR
        if ($method === PaymentMethod::EWallet && $this->isVnpayConfigured()) {
            return false;
        }

        if ($method === PaymentMethod::BankTransfer && $this->isVietQrConfigured()) {
            return false;
        }

        $this->markPaid($order);

        return true;
    }

    public function markPaid(Order $order, ?string $transactionCode = null): void
    {
        if ($order->PaymentStatus === PaymentStatus::Paid->value) {
            return;
        }

        $order->forceFill([
            'PaymentStatus' => PaymentStatus::Paid->value,
            'PaidAt' => now(),
            'TransactionCode' => $transactionCode ?: ($order->TransactionCode ?: $this->newTransactionCode($order)),
        ])->save();
    }

    public function createVnpayUrl(Order $order, string $ipAddress): string
    {
        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => (string) config('services.vnpay.tmn_code'),
            'vnp_Amount' => (int) round((float) $order->TotalAmount * 100),
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => (string) $order->OrderID,
            'vnp_OrderInfo' => 'Thanh toan don hang #' . $order->OrderID,
            'vnp_OrderType' => 'fashion',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => (string) config('services.vnpay.return_url'),
            'vnp_IpAddr' => $ipAddress ?: '127.0.0.1',
            'vnp_CreateDate' => now()->format('YmdHis'),
        ];

        ksort($params);
        $query = http_build_query($params, '', '&', PHP_QUERY_RFC1738);
        $secureHash = hash_hmac('sha512', $query, (string) config('services.vnpay.hash_secret'));

        return rtrim((string) config('services.vnpay.url'), '?') . '?' . $query . '&vnp_SecureHash=' . $secureHash;
    }

    /** @param array<string, mixed> $query */
    public function verifyVnpaySignature(array $query): bool
    {
        $secret = (string) config('services.vnpay.hash_secret');
        $provided = (string) ($query['vnp_SecureHash'] ?? '');

        if ($secret === '' || $provided === '') {
            return false;
        }

        $data = [];
        foreach ($query as $key => $value) {
            if (str_starts_with((string) $key, 'vnp_') && ! in_array($key, ['vnp_SecureHash', 'vnp_SecureHashType'], true)) {
                $data[$key] = (string) $value;
            }
        }

        ksort($data);
        $hashData = http_build_query($data, '', '&', PHP_QUERY_RFC1738);
        $expected = hash_hmac('sha512', $hashData, $secret);

        return hash_equals(strtolower($expected), strtolower($provided));
    }

    public function vietQrUrl(Order $order): ?string
    {
        if (! $this->isVietQrConfigured()) {
            return null;
        }

        $bank = rawurlencode((string) config('services.vietqr.bank_id'));
        $account = rawurlencode((string) config('services.vietqr.account_no'));
        $template = rawurlencode((string) config('services.vietqr.template', 'compact2'));
        $query = http_build_query([
            'amount' => (int) round((float) $order->TotalAmount),
            'addInfo' => 'FS' . $order->OrderID,
            'accountName' => (string) config('services.vietqr.account_name', 'FASHIONSTORE'),
        ]);

        return "https://img.vietqr.io/image/{$bank}-{$account}-{$template}.png?{$query}";
    }

    private function newTransactionCode(Order $order): string
    {
        return sprintf('SIM%s-%06d-%s', now()->format('Ymd'), $order->OrderID, Str::upper(Str::random(6)));
    }
}
