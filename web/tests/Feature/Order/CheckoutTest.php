<?php

namespace Tests\Feature\Order;

use App\Models\Order;
use App\Models\Payment;
use App\Models\UserPackage;
use App\Services\Order\OrderService;
use App\Services\Order\PaymentService;
use App\Services\Order\VnpayService;

class CheckoutTest extends OrderTestCase
{
    private array $form = ['name' => 'Người Mua', 'phone' => '0900000000', 'email' => 'mua@wtcharge.test', 'method' => 'test'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['vnpay.tmn_code' => 'TESTCODE', 'vnpay.hash_secret' => 'khoa-bi-mat-test', 'vnpay.confirm_on_return' => false]);
    }

    /** Giả làm VNPay: ký kết quả bằng cùng khóa bí mật. */
    private function vnpayResult(Payment $payment, array $override = []): string
    {
        $data = $override + [
            'vnp_TmnCode' => 'TESTCODE',
            'vnp_TxnRef' => $payment->transaction_ref,
            'vnp_Amount' => $payment->amount * 100,
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
            'vnp_TransactionNo' => '14400001',
            'vnp_BankCode' => 'NCB',
            'vnp_OrderInfo' => 'Thanh toan don hang',
            'vnp_BankTranNo' => '', // ô trống vẫn phải được tính vào chữ ký
        ];

        return http_build_query($data + ['vnp_SecureHash' => app(VnpayService::class)->sign($data)]);
    }

    private function vnpayPayment(): Payment
    {
        $order = app(OrderService::class)->create($this->user, [['package_id' => $this->packageId('PLUS100'), 'quantity' => 1]]);

        return app(PaymentService::class)->start($order, 'vnpay');
    }

    public function test_checkout_from_cart_with_test_payment(): void
    {
        $this->actingAs($this->user)->withSession(['cart' => [$this->packageId('START40') => 2, $this->packageId('PLUS100') => 1]]);

        $this->get('/checkout')->assertOk()->assertSee('700.000đ');
        $response = $this->post('/checkout', $this->form);

        $order = Order::firstOrFail();
        $response->assertRedirect("/orders/{$order->code}")->assertSessionMissing('cart');
        $this->assertSame(['paid', 700000, 'Người Mua', '0900000000'], [$order->status, $order->total_amount, $order->customer_name, $order->customer_phone]);
        $this->get("/orders/{$order->code}")->assertOk()->assertSee('Hoàn thành')->assertSee('180 kWh');
    }

    public function test_buy_now_keeps_the_cart_and_ignores_price_from_browser(): void
    {
        $cart = [$this->packageId('PLUS100') => 1];
        $this->actingAs($this->user)->withSession(['cart' => $cart]);

        $this->get('/checkout?package_id='.$this->packageId('START40').'&price=1')->assertOk()->assertSee('160.000đ');
        $this->post('/checkout', $this->form + ['price' => 1, 'total_amount' => 1])->assertSessionHas('cart', $cart);

        $this->assertSame(160000, Order::firstOrFail()->total_amount);
    }

    public function test_checkout_validation_and_access(): void
    {
        $this->get('/checkout')->assertRedirect('/login');

        $this->actingAs($this->user);
        $this->get('/checkout')->assertRedirect('/packages');
        $this->get('/checkout?package_id='.$this->packageId('START40'))->assertOk();
        $this->post('/checkout', ['name' => '', 'phone' => '123', 'email' => 'x', 'method' => 'bitcoin'])
            ->assertSessionHasErrors(['name', 'phone', 'email', 'method']);
        $this->assertSame(0, Order::count());

        $order = $this->buy('START40');
        $this->actingAs($this->newUser('khac@wtcharge.test'))->get("/orders/{$order->code}")->assertNotFound();

        $this->user->forceFill(['role' => 'admin'])->save();
        $this->actingAs($this->user)->get('/checkout')->assertForbidden();
    }

    public function test_redirects_to_vnpay_with_a_valid_signed_request(): void
    {
        $this->actingAs($this->user)->get('/checkout?package_id='.$this->packageId('PLUS100'));
        $url = $this->post('/checkout', ['method' => 'vnpay'] + $this->form)->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://sandbox.vnpayment.vn/paymentv2/vpcpay.html?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame('38000000', $query['vnp_Amount']);
        $this->assertTrue(app(VnpayService::class)->hasValidSignature($query));
        $this->assertSame('pending', Order::firstOrFail()->status);
    }

    public function test_ipn_confirms_once(): void
    {
        $payment = $this->vnpayPayment();
        $url = '/payments/vnpay/ipn?'.$this->vnpayResult($payment);

        $this->getJson($url)->assertExactJson(['RspCode' => '00', 'Message' => 'Confirm Success']);
        $this->getJson($url)->assertJson(['RspCode' => '02']);

        $this->assertSame('paid', $payment->order->refresh()->status);
        $this->assertSame(1, UserPackage::count());
        $this->assertSame(['14400001', '00', 'NCB'], array_values($payment->refresh()->only(['gateway_transaction_no', 'gateway_response_code', 'bank_code'])));
    }

    public function test_ipn_rejects_forged_or_wrong_data(): void
    {
        $payment = $this->vnpayPayment();
        $signed = $this->vnpayResult($payment);

        $this->getJson('/payments/vnpay/ipn?'.str_replace('vnp_Amount=38000000', 'vnp_Amount=100', $signed))->assertJson(['RspCode' => '97']);
        $this->getJson('/payments/vnpay/ipn')->assertJson(['RspCode' => '97']);
        $this->getJson('/payments/vnpay/ipn?'.$this->vnpayResult($payment, ['vnp_Amount' => 100]))->assertJson(['RspCode' => '04']);
        $this->getJson('/payments/vnpay/ipn?'.$this->vnpayResult($payment, ['vnp_TxnRef' => 'KHONGCO']))->assertJson(['RspCode' => '01']);

        config(['vnpay.hash_secret' => null]);
        $this->getJson('/payments/vnpay/ipn?'.$this->vnpayResult($payment))->assertJson(['RspCode' => '97']);

        $this->assertSame('pending', $payment->order->refresh()->status);
        $this->assertSame(0, UserPackage::count());
    }

    public function test_cancelled_vnpay_payment_can_be_retried(): void
    {
        $payment = $this->vnpayPayment();
        $order = $payment->order;
        $this->getJson('/payments/vnpay/ipn?'.$this->vnpayResult($payment, ['vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02']))->assertJson(['RspCode' => '00']);
        $this->assertSame('failed', $payment->refresh()->status);

        $this->actingAs($this->user)->get("/orders/{$order->code}")->assertSee('Chờ thanh toán');
        $this->post("/orders/{$order->code}/pay", ['method' => 'vnpay'])->assertRedirect();
        $this->assertSame(2, $order->payments()->distinct()->count('transaction_ref'));
    }

    public function test_return_url_only_updates_order_when_allowed(): void
    {
        $payment = $this->vnpayPayment();
        $url = '/payments/vnpay/return?'.$this->vnpayResult($payment);
        $this->actingAs($this->user);

        $this->get($url)->assertRedirect("/orders/{$payment->order->code}");
        $this->assertSame('pending', $payment->order->refresh()->status);

        config(['vnpay.confirm_on_return' => true]);
        $this->get($url);
        $this->assertSame('paid', $payment->order->refresh()->status);

        $this->get('/payments/vnpay/return?vnp_ResponseCode=00&vnp_SecureHash=gia')->assertRedirect('/packages')->assertSessionHas('error');
    }

    public function test_money_received_for_a_closed_order_is_flagged_for_refund(): void
    {
        $payment = $this->vnpayPayment();
        app(OrderService::class)->cancel($payment->order);

        $this->getJson('/payments/vnpay/ipn?'.$this->vnpayResult($payment))->assertJson(['RspCode' => '00']);

        $this->assertSame('refund_needed', $payment->refresh()->status);
        $this->assertSame(0, UserPackage::count());
    }

    public function test_customer_cannot_confirm_a_vnpay_payment_by_hand(): void
    {
        $payment = $this->vnpayPayment();

        $this->actingAs($this->user)->postJson("/api/payments/{$payment->transaction_ref}/confirm", ['success' => true])->assertForbidden();
        $this->assertSame('pending', $payment->order->refresh()->status);
    }
}
