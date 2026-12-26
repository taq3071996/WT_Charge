<?php

namespace App\Http\Controllers\Order;

use App\Models\Order;
use App\Services\Order\OrderException;
use App\Services\Order\VnpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Nối với cổng VNPay sandbox. Trang đơn hàng (orders.show) là của Tài. */
class VnpayController
{
    public function __construct(private VnpayService $vnpay) {}

    /** POST /orders/{order}/vnpay: chuyển khách sang trang VNPay. */
    public function pay(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        try {
            return redirect()->away($this->vnpay->start($order, $request->ip()));
        } catch (OrderException $e) {
            return redirect()->route('orders.show', $order)->with('error', $e->getMessage());
        }
    }

    /** GET /payments/vnpay/return: trình duyệt của khách quay về sau khi thanh toán. */
    public function return(Request $request): RedirectResponse
    {
        $data = $this->rawQuery($request);

        if (! $this->vnpay->hasValidSignature($data)) {
            return redirect('/')->with('error', 'Kết quả thanh toán không hợp lệ.');
        }

        if (config('vnpay.confirm_on_return')) {
            $this->vnpay->handleResult($data);
        }

        $order = Order::whereRelation('payments', 'transaction_ref', $data['vnp_TxnRef'] ?? '')->firstOrFail();
        [$type, $message] = match (true) {
            $order->status === Order::PAID => ['ok', 'Thanh toán thành công. Số kWh đã được cộng vào tài khoản.'],
            ($data['vnp_ResponseCode'] ?? '') === '00' => ['ok', 'Đã nhận thanh toán, đang chờ VNPay xác nhận. Hãy tải lại trang sau ít phút.'],
            ($data['vnp_ResponseCode'] ?? '') === '24' => ['error', 'Bạn đã hủy thanh toán. Đơn vẫn được giữ, có thể thanh toán lại.'],
            default => ['error', 'Thanh toán không thành công. Bạn có thể thử lại.'],
        };

        return redirect()->route('orders.show', $order)->with($type, $message);
    }

    /** GET /payments/vnpay/ipn: máy chủ VNPay báo kết quả. Đây là nơi cập nhật đơn hàng. */
    public function ipn(Request $request): JsonResponse
    {
        return response()->json($this->vnpay->handleResult($this->rawQuery($request)));
    }

    /** Đọc thẳng chuỗi gốc: Laravel tự cắt khoảng trắng và đổi ô trống thành null, làm sai chữ ký. */
    private function rawQuery(Request $request): array
    {
        parse_str((string) $request->server('QUERY_STRING'), $data);

        return $data;
    }
}
