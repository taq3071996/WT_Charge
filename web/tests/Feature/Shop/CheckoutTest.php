<?php

namespace Tests\Feature\Shop;

use App\Models\Order;
use App\Models\Package;
use App\Models\UserPackage;
use App\Services\Order\OrderService;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Order\OrderTestCase;

class CheckoutTest extends OrderTestCase
{
    public function test_guest_and_admin_cannot_order(): void
    {
        $this->get('/checkout')->assertRedirect('/login');
        $this->post('/checkout')->assertRedirect('/login');

        $this->user->forceFill(['role' => 'admin'])->save();
        $this->actingAs($this->user)->get('/checkout')->assertForbidden();
    }

    public function test_buys_a_package_from_start_to_end(): void
    {
        $id = $this->packageId('PLUS100');
        $this->actingAs($this->user)->get('/packages')->assertSeeText('Thêm vào giỏ');
        $this->post('/cart', ['package_id' => $id, 'quantity' => 2]);
        $this->get('/cart')->assertSee(route('checkout.show'));
        $this->get('/checkout')->assertOk()->assertSeeText(['200 kWh', '760.000đ']);

        $response = $this->submit(760000);

        $order = Order::sole();
        $response->assertRedirect("/orders/{$order->code}");
        $this->assertSame([Order::PAID, 760000, 'Nguyễn Văn A'], [$order->status, $order->total_amount, $order->customer_name]);
        $this->assertNull(session('cart'));
        $this->get("/orders/{$order->code}")->assertSeeText(['Hoàn thành', '760.000đ']);
        $this->get('/purchase-history')->assertSee(route('orders.show', $order));
        $this->get('/my-packages')->assertSeeText('200 kWh');

        // Gửi lại lần nữa không tạo thêm đơn.
        $this->submit(760000)->assertRedirect('/cart');
        $this->assertSame(1, Order::count());
    }

    public function test_empty_cart_goes_back_to_cart(): void
    {
        $this->actingAs($this->user)->get('/checkout')->assertRedirect('/cart');
        $this->submit(0)->assertRedirect('/cart');
        $this->assertSame(0, Order::count());
    }

    public function test_buyer_information_is_required(): void
    {
        $this->fillCart();
        $this->submit(380000, ['name' => '', 'phone' => 'abc', 'email' => 'x'])->assertSessionHasErrors([
            'name' => 'Vui lòng nhập họ tên.', 'phone' => 'Số điện thoại chưa đúng.', 'email' => 'Email chưa đúng.',
        ]);
        $this->assertSame(0, Order::count());
    }

    public function test_price_change_or_stopped_package_needs_review(): void
    {
        $this->fillCart();
        Package::where('code', 'PLUS100')->update(['price' => 400000]);
        $this->submit(380000)->assertRedirect('/checkout')->assertSessionHas('error');

        Package::where('code', 'PLUS100')->update(['is_active' => false]);
        $this->submit(400000)->assertRedirect('/cart');
        $this->assertSame(0, Order::count());
    }

    public function test_payment_can_be_turned_off(): void
    {
        $this->fillCart();
        config(['charging.test_payment_enabled' => false]);

        $this->get('/checkout')->assertSeeText('Thanh toán đang tạm tắt');
        $this->submit(380000)->assertForbidden();
        $this->assertSame(0, Order::count());
    }

    public function test_pending_order_can_be_paid_once_or_cancelled(): void
    {
        $this->actingAs($this->user);
        $paid = $this->pendingOrder();
        $cancelled = $this->pendingOrder();

        $this->get("/orders/{$paid->code}")->assertSeeText(['Chờ thanh toán', 'Hủy đơn']);
        $this->post("/orders/{$paid->code}/pay")->assertSessionHas('ok');
        $this->post("/orders/{$paid->code}/pay")->assertSessionHas('error');
        $this->post("/orders/{$paid->code}/cancel")->assertSessionHas('error');
        $this->assertSame(1, UserPackage::count());

        $this->post("/orders/{$cancelled->code}/cancel")->assertSessionHas('ok');
        $this->assertSame(Order::CANCELLED, $cancelled->refresh()->status);
    }

    public function test_cannot_touch_orders_of_others(): void
    {
        $order = $this->pendingOrder();
        $this->actingAs($this->newUser('khac@wtcharge.test'));

        $this->get("/orders/{$order->code}")->assertNotFound();
        $this->post("/orders/{$order->code}/pay")->assertNotFound();
        $this->post("/orders/{$order->code}/cancel")->assertNotFound();
        $this->assertSame(Order::PENDING, $order->refresh()->status);
    }

    private function fillCart(): void
    {
        $this->actingAs($this->user)->post('/cart', ['package_id' => $this->packageId('PLUS100'), 'quantity' => 1]);
    }

    private function submit(int $total, array $override = []): TestResponse
    {
        return $this->post('/checkout', $override + [
            'name' => 'Nguyễn Văn A', 'phone' => '0900 000 000', 'email' => 'a@example.com', 'total' => $total,
        ]);
    }

    private function pendingOrder(): Order
    {
        return app(OrderService::class)->create($this->user, [['package_id' => $this->packageId('START40'), 'quantity' => 1]]);
    }
}
