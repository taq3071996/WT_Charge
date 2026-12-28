<?php

namespace Tests\Feature\Order;

use App\Models\Payment;
use App\Models\UserPackage;
use App\Services\Order\OrderService;
use App\Services\Order\PaymentService;
use App\Services\Order\VnpayService;

class VnpayTest extends OrderTestCase
{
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

    public function test_redirects_to_vnpay_with_a_valid_signed_request(): void
    {
        $order = app(OrderService::class)->create($this->user, [['package_id' => $this->packageId('PLUS100'), 'quantity' => 1]]);
        $this->post("/orders/{$order->code}/vnpay")->assertRedirect('/login');

        $url = $this->actingAs($this->user)->post("/orders/{$order->code}/vnpay")->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame('38000000', $query['vnp_Amount']);
        $this->assertTrue(app(VnpayService::class)->hasValidSignature($query));
        $this->assertSame('pending', $order->refresh()->status);

        $this->actingAs($this->newUser('khac@wtcharge.test'))->post("/orders/{$order->code}/vnpay")->assertNotFound();
    }

    public function test_refuses_when_not_configured_or_order_is_closed(): void
    {
        $order = $this->buy('START40');
        $this->actingAs($this->user)->post("/orders/{$order->code}/vnpay")->assertRedirect("/orders/{$order->code}")->assertSessionHas('error');

        config(['vnpay.tmn_code' => null]);
        $this->post("/orders/{$order->code}/vnpay")->assertSessionHas('error', 'Chưa cấu hình VNPay.');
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

        $this->actingAs($this->user)->post("/orders/{$order->code}/vnpay")->assertRedirect();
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

        $this->get('/payments/vnpay/return?vnp_ResponseCode=00&vnp_SecureHash=gia')->assertRedirect('/')->assertSessionHas('error');
    }

    public function test_money_received_for_a_closed_order_is_flagged_for_refund(): void
    {
        $payment = $this->vnpayPayment();
        app(OrderService::class)->cancel($payment->order);

        $this->getJson('/payments/vnpay/ipn?'.$this->vnpayResult($payment))->assertJson(['RspCode' => '00']);

        $this->assertSame('refund_needed', $payment->refresh()->status);
        $this->assertSame(0, UserPackage::count());
    }

    public function test_failed_second_payment_after_order_is_paid_is_closed_quietly(): void
    {
        $first = $this->vnpayPayment();
        $order = $first->order;
        $payments = app(PaymentService::class);
        [$viaIpn, $viaReturn] = [$payments->start($order, 'vnpay'), $payments->start($order, 'vnpay')];
        $this->getJson('/payments/vnpay/ipn?'.$this->vnpayResult($first))->assertJson(['RspCode' => '00']);

        // Khách mở nhiều trang VNPay: trả xong ở trang đầu, rồi hủy ở các trang còn lại.
        $cancelled = ['vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02'];
        $this->getJson('/payments/vnpay/ipn?'.$this->vnpayResult($viaIpn, $cancelled))->assertExactJson(['RspCode' => '00', 'Message' => 'Confirm Success']);

        config(['vnpay.confirm_on_return' => true]);
        $this->actingAs($this->user)->get('/payments/vnpay/return?'.$this->vnpayResult($viaReturn, $cancelled))->assertRedirect("/orders/{$order->code}");

        $this->assertSame('failed', $viaIpn->refresh()->status);
        $this->assertSame('failed', $viaReturn->refresh()->status);
        $this->assertSame('24', $viaIpn->gateway_response_code);
        $this->assertSame('paid', $order->refresh()->status);
        $this->assertSame(1, UserPackage::count());
    }

    public function test_customer_cannot_confirm_a_vnpay_payment_by_hand(): void
    {
        $payment = $this->vnpayPayment();

        $this->actingAs($this->user)->postJson("/api/payments/{$payment->transaction_ref}/confirm", ['success' => true])->assertForbidden();
        $this->assertSame('pending', $payment->order->refresh()->status);
    }
}
