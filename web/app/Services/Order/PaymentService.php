<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(private QuotaService $quota) {}

    /**
     * Mở một giao dịch: 'test' (thử nghiệm) hoặc 'vnpay'.
     * Giao dịch thử nghiệm đang chờ thì dùng lại. VNPay cần mã mới cho mỗi lần thanh toán.
     */
    public function start(Order $order, string $method = 'test'): Payment
    {
        return DB::transaction(function () use ($order, $method) {
            RowLock::acquire('orders', $order->id);
            $order = Order::findOrFail($order->id);

            if ($order->status !== Order::PENDING) {
                throw new OrderException('Đơn này không còn chờ thanh toán.');
            }

            $pending = $method === 'test'
                ? $order->payments()->where('method', 'test')->where('status', Payment::PENDING)->first()
                : null;

            return $pending
                ?? $order->payments()->create([
                    'transaction_ref' => $method === 'test' ? 'TEST-'.Str::ulid() : 'VNP'.Str::ulid(),
                    'method' => $method,
                    'status' => Payment::PENDING,
                    'amount' => $order->total_amount,
                ]);
        });
    }

    /**
     * Nhận kết quả thanh toán. Gọi lặp nhiều lần vẫn chỉ cộng kWh một lần.
     *
     * Khóa dòng đơn hàng trước: hai lời gọi đến cùng lúc phải xếp hàng, lời gọi sau
     * đọc thấy giao dịch đã xử lý và trả lại kết quả cũ.
     *
     * @param  array<string, ?string>  $gateway  thông tin cổng thanh toán báo về, nếu có
     */
    public function confirm(Payment $payment, bool $success, array $gateway = []): Payment
    {
        return DB::transaction(function () use ($payment, $success, $gateway) {
            RowLock::acquire('orders', $payment->order_id);
            $order = Order::findOrFail($payment->order_id);
            $payment = Payment::findOrFail($payment->id);

            if ($payment->status !== Payment::PENDING) {
                return $payment;
            }

            if ($order->status !== Order::PENDING) {
                // Đơn đã hủy hoặc đã trả trước đó thì không cộng kWh, nhưng vẫn ghi lại kết quả của cổng:
                // khách đã trả tiền thì cần hoàn, giao dịch thất bại thì đóng lại.
                if ($payment->method !== 'test') {
                    $payment->update($gateway + [
                        'status' => $success ? Payment::REFUND_NEEDED : Payment::FAILED,
                        'confirmed_at' => now(),
                    ]);

                    return $payment;
                }

                throw new OrderException('Đơn này không còn chờ thanh toán.');
            }

            $payment->update($gateway + [
                'status' => $success ? Payment::SUCCESS : Payment::FAILED,
                'confirmed_at' => now(),
            ]);

            if ($success) {
                $order->update(['status' => Order::PAID, 'paid_at' => now()]);
                $this->quota->creditOrder($order);
            }

            return $payment;
        });
    }
}
