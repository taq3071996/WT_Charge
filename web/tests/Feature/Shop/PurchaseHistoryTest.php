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

    public function test_shows_dates_in_vietnam_time(): void
    {
        $this->travelTo('2026-12-25 18:30:00'); // giờ UTC, ở Việt Nam là 01:30 ngày 26
        $this->buy('START40');

        $this->actingAs($this->user)->get('/purchase-history')->assertSeeText('26/12/2026');
        $this->get('/my-packages')->assertSeeText(['26/12/2026', '25/01/2027']);
    }

    private function pendingOrder(): Order
    {
        return app(OrderService::class)->create($this->user, [['package_id' => $this->packageId('START40'), 'quantity' => 1]]);
    }
}
