<?php

namespace App\Http\Controllers\Order;

use App\Models\Order;
use App\Models\Package;
use App\Services\Order\OrderException;
use App\Services\Order\OrderService;
use App\Services\Order\PaymentService;
use App\Services\Order\QuotaService;
use App\Services\Order\VnpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Các trang đặt hàng và thanh toán. */
class CheckoutController
{
    public function __construct(
        private OrderService $orders,
        private PaymentService $payments,
        private VnpayService $vnpay,
    ) {}

    /**
     * GET /checkout: lấy hàng từ giỏ, hoặc từ nút "Mua ngay" (?package_id=1&quantity=2).
     * Giỏ hàng (Tài) lưu trong session: session('cart') = [package_id => số lượng].
     */
    public function show(Request $request): View|RedirectResponse
    {
        $this->mustBeCustomer($request);

        if ($request->filled('package_id')) {
            $data = $request->validate([
                'package_id' => ['required', 'integer'],
                'quantity' => ['nullable', 'integer', 'min:1', 'max:10'],
            ]);
            $request->session()->put('checkout', ['source' => 'buy_now', 'items' => [$data['package_id'] => (int) ($data['quantity'] ?? 1)]]);
        } else {
            $request->session()->put('checkout', ['source' => 'cart', 'items' => $request->session()->get('cart', [])]);
        }

        $lines = $this->lines($request);

        if ($lines->isEmpty()) {
            return redirect()->route('packages.index')->with('error', 'Bạn chưa chọn gói nào để đặt hàng.');
        }

        return view('order.checkout', ['lines' => $lines, 'user' => $request->user(), 'methods' => $this->methods()]);
    }

    /** POST /checkout: tạo đơn rồi chuyển sang thanh toán. */
    public function store(Request $request): RedirectResponse
    {
        $this->mustBeCustomer($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^0\d{9}$/'],
            'email' => ['required', 'email', 'max:255'],
            'method' => ['required', Rule::in(array_keys($this->methods()))],
        ], [
            'name.required' => 'Hãy nhập họ tên.',
            'phone.*' => 'Số điện thoại gồm 10 chữ số, bắt đầu bằng 0.',
            'email.*' => 'Email chưa đúng.',
            'method.*' => 'Hãy chọn cách thanh toán.',
        ]);

        $lines = $this->lines($request);

        if ($lines->isEmpty()) {
            return redirect()->route('packages.index')->with('error', 'Bạn chưa chọn gói nào để đặt hàng.');
        }

        // Chỉ gửi mã gói và số lượng. Giá do OrderService đọc lại từ CSDL.
        $order = $this->orders->create(
            $request->user(),
            $lines->map(fn ($line) => ['package_id' => $line['package']->id, 'quantity' => $line['quantity']])->all(),
            $data
        );

        if ($request->session()->pull('checkout.source') === 'cart') {
            $request->session()->forget('cart');
        }
        $request->session()->forget('checkout');

        return $this->startPayment($request, $order, $data['method']);
    }

    /** GET /orders/{order}: kết quả đặt hàng. */
    public function order(Request $request, Order $order, QuotaService $quota): View
    {
        $this->mustOwn($request, $order);

        return view('order.show', [
            'order' => $order->load(['items', 'payments' => fn ($q) => $q->latest('id')]),
            'methods' => $this->methods(),
            'remaining' => $quota->remaining($request->user()->id),
        ]);
    }

    /** POST /orders/{order}/pay: thanh toán lại đơn đang chờ. */
    public function pay(Request $request, Order $order): RedirectResponse
    {
        $this->mustOwn($request, $order);
        $data = $request->validate(['method' => ['required', Rule::in(array_keys($this->methods()))]]);

        return $this->startPayment($request, $order, $data['method']);
    }

    /** POST /orders/{order}/cancel */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->mustOwn($request, $order);

        try {
            $this->orders->cancel($order);
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)->with('ok', 'Đã hủy đơn hàng.');
    }

    /** GET /payments/vnpay/return: trình duyệt của khách quay về sau khi thanh toán. */
    public function vnpayReturn(Request $request): RedirectResponse
    {
        $data = $this->rawQuery($request);

        if (! $this->vnpay->hasValidSignature($data)) {
            return redirect()->route('packages.index')->with('error', 'Kết quả thanh toán không hợp lệ.');
        }

        if (config('vnpay.confirm_on_return')) {
            $this->vnpay->handleResult($data);
        }

        $order = Order::whereRelation('payments', 'transaction_ref', $data['vnp_TxnRef'] ?? '')->firstOrFail();

        return match ($data['vnp_ResponseCode'] ?? '') {
            '00' => redirect()->route('orders.show', $order)
                ->with($order->status === Order::PENDING ? ['ok' => 'Đã thanh toán. Đang chờ VNPay xác nhận, hãy tải lại trang sau ít phút.'] : []),
            '24' => redirect()->route('orders.show', $order)->with('error', 'Bạn đã hủy thanh toán. Đơn vẫn được giữ, có thể thanh toán lại.'),
            default => redirect()->route('orders.show', $order)->with('error', 'Thanh toán không thành công. Bạn có thể thử lại.'),
        };
    }

    /** GET /payments/vnpay/ipn: máy chủ VNPay báo kết quả. Đây là nơi cập nhật đơn hàng. */
    public function vnpayIpn(Request $request): JsonResponse
    {
        return response()->json($this->vnpay->handleResult($this->rawQuery($request)));
    }

    /** Đọc thẳng chuỗi gốc: Laravel tự cắt khoảng trắng và đổi ô trống thành null, làm sai chữ ký. */
    private function rawQuery(Request $request): array
    {
        parse_str((string) $request->server('QUERY_STRING'), $data);

        return $data;
    }

    private function startPayment(Request $request, Order $order, string $method): RedirectResponse
    {
        try {
            $payment = $this->payments->start($order, $method);
        } catch (OrderException $e) {
            return redirect()->route('orders.show', $order)->with('error', $e->getMessage());
        }

        if ($method === 'vnpay') {
            return redirect()->away($this->vnpay->paymentUrl($payment, $request->ip()));
        }

        // Thanh toán thử nghiệm: xác nhận thành công ngay.
        $this->payments->confirm($payment, true);

        return redirect()->route('orders.show', $order);
    }

    /** @return array<string, array{string, string}> các cách thanh toán đang bật */
    private function methods(): array
    {
        return array_filter([
            'vnpay' => $this->vnpay->isConfigured() ? ['VNPay (sandbox)', 'Chuyển sang trang VNPay thử nghiệm.'] : null,
            'test' => config('charging.test_payment_enabled') ? ['Thanh toán thử nghiệm', 'Không trừ tiền thật. Đơn hàng được xác nhận ngay.'] : null,
        ]);
    }

    /** @return Collection<int, array{package: Package, quantity: int, total: int}> */
    private function lines(Request $request): Collection
    {
        $items = $request->session()->get('checkout.items', []);

        return Package::active()->whereIn('id', array_keys($items))->orderBy('id')->get()
            ->map(fn (Package $package) => [
                'package' => $package,
                'quantity' => (int) $items[$package->id],
                'total' => $package->price * (int) $items[$package->id],
            ])
            ->filter(fn ($line) => $line['quantity'] >= 1)->values();
    }

    private function mustBeCustomer(Request $request): void
    {
        abort_if($request->user()->role === 'admin', 403, 'Tài khoản quản trị không đặt hàng.');
    }

    private function mustOwn(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}
