<?php

namespace Tests\Feature\Shop;

use App\Models\Order;
use App\Services\Order\OrderService;
use Tests\Feature\Order\OrderTestCase;

class PurchaseHistoryTest extends OrderTestCase
{
    public function test_guest_must_log_in(): void
    {
        $this->get('/purchase-history')->assertRedirect('/login');
    }

    public function test_shows_only_own_orders_newest_first(): void
    {
        $paid = $this->buy('PLUS100', 2);
        $cancelled = $this->pendingOrder();
        $cancelled->update(['status' => Order::CANCELLED]);
        $pending = $this->pendingOrder();

        $this->actingAs($this->user)->get('/purchase-history')->assertOk()
            ->assertSeeTextInOrder([$pending->code, 'Chờ thanh toán', $cancelled->code, 'Đã hủy', $paid->code, '760.000đ', 'Hoàn thành']);

        $this->actingAs($this->newUser('khac@wtcharge.test'))->get('/purchase-history')
            ->assertSeeText('Bạn chưa có đơn hàng nào')
            ->assertDontSeeText($paid->code);
    }

    public function test_splits_orders_into_pages_of_ten(): void
    {
        $oldest = $this->pendingOrder();
        for ($i = 0; $i < 10; $i++) {
            $this->pendingOrder();
        }

        $this->actingAs($this->user)->get('/purchase-history')->assertSeeText('Trang 1 / 2')->assertDontSeeText($oldest->code);
        $this->get('/purchase-history?page=2')->assertSeeText($oldest->code);
    }

    private function pendingOrder(): Order
    {
        return app(OrderService::class)->create($this->user, [['package_id' => $this->packageId('START40'), 'quantity' => 1]]);
    }
}
