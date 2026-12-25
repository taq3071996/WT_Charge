<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(private QuotaService $quota) {}

    /** Mở một giao dịch thử nghiệm. Đang có giao dịch chờ thì dùng lại. */
    public function start(Order $order): Payment
    {
        return DB::transaction(function () use ($order) {
            RowLock::acquire('orders', $order->id);
            $order = Order::findOrFail($order->id);

            if ($order->status !== Order::PENDING) {
                throw new OrderException('Đơn này không còn chờ thanh toán.');
            }

            return $order->payments()->where('status', Payment::PENDING)->first()
                ?? $order->payments()->create([
                    'transaction_ref' => 'TEST-'.Str::ulid(),
                    'method' => 'test',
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
     */
    public function confirm(Payment $payment, bool $success): Payment
    {
        return DB::transaction(function () use ($payment, $success) {
            RowLock::acquire('orders', $payment->order_id);
            $order = Order::findOrFail($payment->order_id);
            $payment = Payment::findOrFail($payment->id);

            if ($payment->status !== Payment::PENDING) {
                return $payment;
            }

            if ($order->status !== Order::PENDING) {
                throw new OrderException('Đơn này không còn chờ thanh toán.');
            }

            $payment->update([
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
