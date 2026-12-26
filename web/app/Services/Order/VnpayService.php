<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\Payment;

/** Tạo địa chỉ thanh toán và kiểm tra kết quả của cổng VNPay (phiên bản 2.1.0). */
class VnpayService
{
    public function __construct(private PaymentService $payments) {}

    public function isConfigured(): bool
    {
        return filled(config('vnpay.tmn_code')) && filled(config('vnpay.hash_secret'));
    }

    /** Mở giao dịch cho đơn đang chờ và trả về địa chỉ trang thanh toán VNPay. */
    public function start(Order $order, string $ip): string
    {
        if (! $this->isConfigured()) {
            throw new OrderException('Chưa cấu hình VNPay.');
        }

        return $this->paymentUrl($this->payments->start($order, 'vnpay'), $ip);
    }

    /** Payment request: địa chỉ để chuyển khách sang trang VNPay. */
    public function paymentUrl(Payment $payment, string $ip): string
    {
        $now = now('Asia/Ho_Chi_Minh'); // VNPay quy định giờ GMT+7

        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => config('vnpay.tmn_code'),
            'vnp_Amount' => $payment->amount * 100, // VNPay yêu cầu nhân 100
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => $payment->transaction_ref,
            'vnp_OrderInfo' => 'Thanh toan don hang '.str_replace('-', '', $payment->order->code),
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => route('vnpay.return'),
            'vnp_IpAddr' => $ip,
            'vnp_CreateDate' => $now->format('YmdHis'),
            'vnp_ExpireDate' => $now->copy()->addMinutes(15)->format('YmdHis'),
        ];

        return config('vnpay.url').'?'.$this->queryString($params).'&vnp_SecureHash='.$this->sign($params);
    }

    /** Dữ liệu có đúng do VNPay ký không. Sai chữ ký thì không được tin bất kỳ trường nào. */
    public function hasValidSignature(array $data): bool
    {
        $given = $data['vnp_SecureHash'] ?? '';

        return $this->isConfigured() && is_string($given)
            && hash_equals($this->sign($data), strtolower($given));
    }

    /**
     * Xử lý kết quả VNPay báo về và trả mã theo quy định của VNPay.
     *
     * @return array{RspCode: string, Message: string}
     */
    public function handleResult(array $data): array
    {
        if (! $this->hasValidSignature($data)) {
            return ['RspCode' => '97', 'Message' => 'Invalid signature'];
        }

        $payment = Payment::where('method', 'vnpay')->where('transaction_ref', $data['vnp_TxnRef'] ?? '')->first();

        if (! $payment) {
            return ['RspCode' => '01', 'Message' => 'Order not found'];
        }

        if ((int) ($data['vnp_Amount'] ?? 0) !== $payment->amount * 100) {
            return ['RspCode' => '04', 'Message' => 'Invalid amount'];
        }

        if ($payment->status !== Payment::PENDING) {
            return ['RspCode' => '02', 'Message' => 'Order already confirmed'];
        }

        $success = ($data['vnp_ResponseCode'] ?? '') === '00' && ($data['vnp_TransactionStatus'] ?? '') === '00';

        $this->payments->confirm($payment, $success, [
            'gateway_transaction_no' => $data['vnp_TransactionNo'] ?? null,
            'gateway_response_code' => $data['vnp_ResponseCode'] ?? null,
            'bank_code' => $data['vnp_BankCode'] ?? null,
        ]);

        return ['RspCode' => '00', 'Message' => 'Confirm Success'];
    }

    /** Ký HMAC-SHA512 trên các trường vnp_ đã xếp theo tên, trừ chính chữ ký. */
    public function sign(array $data): string
    {
        $data = array_filter(
            $data,
            fn ($value, $key) => is_scalar($value) && str_starts_with((string) $key, 'vnp_')
                && ! in_array($key, ['vnp_SecureHash', 'vnp_SecureHashType'], true),
            ARRAY_FILTER_USE_BOTH
        );

        return hash_hmac('sha512', $this->queryString($data), (string) config('vnpay.hash_secret'));
    }

    private function queryString(array $params): string
    {
        ksort($params);

        return http_build_query($params);
    }
}
