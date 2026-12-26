<?php

namespace App\Http\Controllers\Shop;

use App\Models\Order;
use App\Services\Order\OrderException;
use App\Services\Order\OrderService;
use App\Services\Order\PaymentService;
use App\Services\Shop\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController
{
    public function __construct(
        private Cart $cart,
        private OrderService $orders,
        private PaymentService $payments,
    ) {}

    /** GET /checkout */
    public function show(Request $request): View|RedirectResponse
    {
        if ($this->cartNeedsReview()) {
            return $this->backToCart();
        }

        return view('shop.checkout', [
            'lines' => $this->cart->lines(),
            'user' => $request->user(),
            'canPay' => $this->canPay(),
        ]);
    }

    /** POST /checkout: tạo đơn từ giỏ hàng rồi thanh toán thử nghiệm. */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->canPay(), 403, 'Thanh toán thử nghiệm đang tắt.');

        if ($this->cartNeedsReview()) {
            return $this->backToCart();
        }

        $customer = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9 .]{9,15}$/'],
            'email' => ['required', 'email', 'max:255'],
        ], [
            'required' => 'Vui lòng nhập :attribute.',
            'max' => ':Attribute quá dài.',
            'phone.regex' => 'Số điện thoại chưa đúng.',
            'email.email' => 'Email chưa đúng.',
        ], ['name' => 'họ tên', 'phone' => 'số điện thoại', 'email' => 'email']);

        // Giá hoặc giỏ hàng đổi sau khi mở trang thì cho khách xem lại, không tự trừ số tiền khác.
        if ($request->integer('total') !== $this->cart->lines()->sum('total')) {
            return redirect()->route('checkout.show')->withInput()
                ->with('error', 'Tổng tiền đã thay đổi. Vui lòng xem lại đơn hàng.');
        }

        try {
            $order = $this->orders->create($request->user(), $this->orderItems(), $customer);
        } catch (OrderException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        $this->cart->clear();

        return $this->payOrder($order);
    }

    /** GET /orders/{order} */
    public function order(Request $request, Order $order): View
    {
        $this->mustOwn($request, $order);

        return view('shop.order', ['order' => $order->load('items'), 'canPay' => $this->canPay()]);
    }

    /** POST /orders/{order}/pay */
    public function pay(Request $request, Order $order): RedirectResponse
    {
        $this->mustOwn($request, $order);
        abort_unless($this->canPay(), 403, 'Thanh toán thử nghiệm đang tắt.');

        return $this->payOrder($order);
    }

    /** POST /orders/{order}/cancel */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->mustOwn($request, $order);
        $to = redirect()->route('orders.show', $order);

        try {
            $this->orders->cancel($order);
        } catch (OrderException $e) {
            return $to->with('error', $e->getMessage());
        }

        return $to->with('ok', 'Đã hủy đơn hàng.');
    }

    private function payOrder(Order $order): RedirectResponse
    {
        $to = redirect()->route('orders.show', $order);

        try {
            $this->payments->confirm($this->payments->start($order), true);
        } catch (OrderException $e) {
            return $to->with('error', $e->getMessage());
        }

        return $to->with('ok', 'Thanh toán thành công. Số kWh đã được cộng vào tài khoản.');
    }

    /** Giỏ trống, hoặc có gói vừa ngừng bán. */
    private function cartNeedsReview(): bool
    {
        return $this->cart->items() === [] || $this->cart->lines()->count() !== count($this->cart->items());
    }

    private function backToCart(): RedirectResponse
    {
        return redirect()->route('cart.index')->with('error', 'Vui lòng kiểm tra lại giỏ hàng trước khi đặt.');
    }

    private function orderItems(): array
    {
        return $this->cart->lines()
            ->map(fn (array $line) => ['package_id' => $line['package']->id, 'quantity' => $line['quantity']])
            ->all();
    }

    private function canPay(): bool
    {
        return (bool) config('charging.test_payment_enabled');
    }

    // Trả 404 thay vì 403 để không lộ rằng mã đơn đó có tồn tại.
    private function mustOwn(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}
