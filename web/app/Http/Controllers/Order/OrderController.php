<?php

namespace App\Http\Controllers\Order;

use App\Models\ChargingSession;
use App\Models\Order;
use App\Models\Payment;
use App\Models\UserPackage;
use App\Services\Order\OrderService;
use App\Services\Order\PaymentService;
use App\Services\Order\QuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** API đơn hàng của khách đang đăng nhập. Mọi hàm đều chỉ thấy dữ liệu của chính khách đó. */
class OrderController
{
    /** GET /api/orders */
    public function index(Request $request): JsonResponse
    {
        $orders = Order::with('items')->where('user_id', $request->user()->id)->latest()->latest('id')->paginate(20);

        return response()->json($orders);
    }

    /** POST /api/orders {"items": [{"package_id": 1, "quantity": 2}], "customer": {"name", "phone", "email"}} */
    public function store(Request $request, OrderService $orders): JsonResponse
    {
        // Theo bảng phân quyền: quản trị viên không đặt hàng.
        abort_if($request->user()->role === 'admin', 403, 'Tài khoản quản trị không đặt hàng.');

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.package_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10'],
            'customer.name' => ['nullable', 'string', 'max:100'],
            'customer.phone' => ['nullable', 'string', 'max:20'],
            'customer.email' => ['nullable', 'email', 'max:255'],
        ]);

        $order = $orders->create($request->user(), $data['items'], $data['customer'] ?? []);

        return response()->json(['data' => $order], 201);
    }

    /** GET /api/orders/{order} */
    public function show(Request $request, Order $order): JsonResponse
    {
        $this->mustOwn($request, $order);

        return response()->json(['data' => $order->load('items', 'payments')]);
    }

    /** POST /api/orders/{order}/cancel */
    public function cancel(Request $request, Order $order, OrderService $orders): JsonResponse
    {
        $this->mustOwn($request, $order);

        return response()->json(['data' => $orders->cancel($order)]);
    }

    /** POST /api/orders/{order}/payments: mở giao dịch thử nghiệm. */
    public function pay(Request $request, Order $order, PaymentService $payments): JsonResponse
    {
        $this->mustOwn($request, $order);
        $this->mustAllowTestPayment();

        return response()->json(['data' => $payments->start($order)], 201);
    }

    /** POST /api/payments/{payment}/confirm {"success": true}: thay cho trang của cổng thanh toán. */
    public function confirm(Request $request, Payment $payment, PaymentService $payments): JsonResponse
    {
        $this->mustOwn($request, $payment->order);
        $this->mustAllowTestPayment();
        // Giao dịch VNPay chỉ được xác nhận bằng dữ liệu VNPay đã ký.
        abort_unless($payment->method === 'test', 403, 'Giao dịch này phải do cổng thanh toán xác nhận.');
        $data = $request->validate(['success' => ['required', 'boolean']]);

        $payment = $payments->confirm($payment, (bool) $data['success']);

        return response()->json(['data' => $payment->load('order')]);
    }

    /** GET /api/my/packages: gói của tôi và tổng kWh còn lại. */
    public function myPackages(Request $request, QuotaService $quota): JsonResponse
    {
        $userId = $request->user()->id;

        return response()->json([
            'remaining_kwh' => $quota->remaining($userId),
            'data' => UserPackage::with('package:id,code,name')->where('user_id', $userId)->orderBy('expires_at')->get(),
        ]);
    }

    /** GET /api/my/charging-sessions */
    public function mySessions(Request $request): JsonResponse
    {
        return response()->json(
            ChargingSession::where('user_id', $request->user()->id)->latest('ended_at')->paginate(20)
        );
    }

    // Trả 404 thay vì 403 để không lộ rằng mã đơn đó có tồn tại.
    private function mustOwn(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }

    private function mustAllowTestPayment(): void
    {
        abort_unless(config('charging.test_payment_enabled'), 403, 'Thanh toán thử nghiệm đang tắt.');
    }
}
