<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Order\VnpayController;
use App\Models\Order;
use App\Models\Package;
use App\Services\Order\OrderException;
use App\Services\Order\OrderService;
use App\Services\Order\PaymentService;
use App\Services\Order\VnpayService;
use App\Services\Shop\Cart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Giỏ hàng, đặt hàng và thanh toán, dùng lại các service của web. */
class ShopController
{
    public function __construct(
        private Cart $cart,
        private OrderService $orders,
        private PaymentService $payments,
        private VnpayService $vnpay,
    ) {}

    public function cart(): JsonResponse
    {
        $lines = $this->cart->lines();
        $removed = array_diff(array_keys($this->cart->items()), $lines->pluck('package.id')->all());

        return response()->json([
            'data' => $lines->map(fn (array $line) => [
                'package' => $line['package']->only(['id', 'name', 'kwh', 'price', 'validity_days']),
                'quantity' => $line['quantity'],
                'total' => $line['total'],
            ]),
            'total' => $lines->sum('total'),
            'count' => $this->cart->count(),
            'max' => Cart::MAX_QUANTITY,
            'has_removed' => $removed !== [],
        ]);
    }

    public function add(Request $request): JsonResponse
    {
        $data = $request->validate(['package_id' => ['required', 'integer']] + $this->quantityRule(), $this->quantityMessage());
        $package = Package::active()->findOrFail($data['package_id']);
        abort_unless($this->cart->add($package->id, $data['quantity']), 422, $this->limitMessage());

        return $this->cart();
    }

    public function update(Request $request, int $id): JsonResponse
    {
        abort_unless(isset($this->cart->items()[$id]), 404, 'Gói này không còn trong giỏ.');
        $this->cart->put($id, $request->validate($this->quantityRule(), $this->quantityMessage())['quantity']);

        return $this->cart();
    }

    public function remove(int $id): JsonResponse
    {
        $this->cart->remove($id);

        return $this->cart();
    }

    /** Bỏ các gói đã ngừng bán khỏi giỏ. */
    public function removeStale(): JsonResponse
    {
        $selling = $this->cart->lines()->pluck('package.id')->all();
        foreach (array_diff(array_keys($this->cart->items()), $selling) as $id) {
            $this->cart->remove($id);
        }

        return $this->cart();
    }

    /** Tạo đơn từ giỏ rồi thanh toán. Các bước kiểm tra giống trang đặt hàng của web. */
    public function checkout(Request $request): JsonResponse
    {
        $method = $this->method($request);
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

        $lines = $this->cart->lines();
        abort_if($lines->isEmpty() || $lines->count() !== count($this->cart->items()), 409,
            'Giỏ hàng đã thay đổi. Vui lòng kiểm tra lại trước khi đặt.');
        // Giá đổi sau khi khách mở trang thì cho xem lại, không tự trừ số tiền khác.
        abort_if($request->integer('total') !== $lines->sum('total'), 409, 'Tổng tiền đã thay đổi. Vui lòng xem lại đơn hàng.');

        $order = $this->orders->create(
            $request->user(),
            $lines->map(fn (array $line) => ['package_id' => $line['package']->id, 'quantity' => $line['quantity']])->all(),
            $customer
        );
        $this->cart->clear();

        return $this->payOrder($request, $order, $method)->setStatusCode(201);
    }

    public function pay(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return $this->payOrder($request, $order, $this->method($request));
    }

    /** Lỗi thanh toán không làm mất đơn: App mở đơn hàng ra để khách thử lại. */
    private function payOrder(Request $request, Order $order, string $method): JsonResponse
    {
        $url = null;
        $error = null;

        try {
            if ($method === 'vnpay') {
                $url = $this->returnToApp($this->vnpay->start($order, $request->ip()));
            } else {
                $this->payments->confirm($this->payments->start($order), true);
            }
        } catch (OrderException $e) {
            $error = $e->getMessage();
        }

        return response()->json(['order' => $order->fresh()->only(['code', 'status']), 'redirect' => $url, 'error' => $error]);
    }

    /** GET /api/app/vnpay/return: xử lý như web, rồi mở màn hình đơn hàng trong App thay vì trang web. */
    public function vnpayReturn(Request $request, VnpayController $web): RedirectResponse
    {
        $path = (string) parse_url($web->return($request)->getTargetUrl(), PHP_URL_PATH);

        return redirect('/app/#'.(preg_match('#/orders/([A-Za-z0-9-]+)$#', $path, $match) ? "/order/$match[1]" : '/orders'));
    }

    /** Đổi địa chỉ quay về trong link VNPay sang App, rồi ký lại. */
    private function returnToApp(string $url): string
    {
        [$base, $query] = explode('?', $url, 2);
        parse_str($query, $params);
        unset($params['vnp_SecureHash']);
        $params['vnp_ReturnUrl'] = route('app.vnpay.return');
        ksort($params);

        return $base.'?'.http_build_query($params).'&vnp_SecureHash='.$this->vnpay->sign($params);
    }

    private function method(Request $request): string
    {
        $method = $request->validate(['method' => ['required', 'in:test,vnpay']])['method'];
        abort_if($method === 'test' && ! config('charging.test_payment_enabled'), 403, 'Thanh toán thử nghiệm đang tắt.');
        abort_if($method === 'vnpay' && ! $this->vnpay->isConfigured(), 403, 'Chưa cấu hình VNPay.');

        return $method;
    }

    private function quantityRule(): array
    {
        return ['quantity' => ['required', 'integer', 'between:1,'.Cart::MAX_QUANTITY]];
    }

    private function quantityMessage(): array
    {
        return ['quantity.*' => $this->limitMessage()];
    }

    private function limitMessage(): string
    {
        return 'Mỗi gói mua từ 1 đến '.Cart::MAX_QUANTITY.' cái trong một đơn.';
    }
}
