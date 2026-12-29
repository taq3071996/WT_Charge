<?php

namespace Tests\Feature\Shop;

use App\Models\Package;
use Database\Seeders\MapDataSeeder;
use Tests\Feature\Order\OrderTestCase;

class BreadcrumbTest extends OrderTestCase
{
    public function test_shop_pages_show_their_parent_pages(): void
    {
        $order = $this->buy('PLUS100');
        $this->actingAs($this->user);

        $this->assertTrail('/packages', ['Trang chủ', 'Gói sạc']);
        $this->assertTrail('/packages/'.$this->packageId('PLUS100'), ['Trang chủ', 'Gói sạc', 'Gói Phổ thông']);
        $this->assertTrail("/orders/{$order->code}", ['Trang chủ', 'Lịch sử mua', "Đơn hàng {$order->code}"]);

        $this->post('/cart', ['package_id' => $this->packageId('PLUS100'), 'quantity' => 1]);
        $this->assertTrail('/checkout', ['Trang chủ', 'Giỏ hàng', 'Đặt hàng']);
        $this->get('/checkout')->assertSee('<a href="'.route('cart.index').'" class="hover:text-brand hover:underline">Giỏ hàng</a>', false);
    }

    public function test_trip_pages_show_their_parent_pages(): void
    {
        $this->seed(MapDataSeeder::class);
        $input = ['start' => 'TP Hồ Chí Minh', 'destination' => 'Đà Lạt', 'vehicle' => 'vf9', 'battery' => 60];

        $this->assertTrail(route('trip-planner.result', $input), ['Trang chủ', 'Lịch trình', 'Kết quả chuyến đi']);
        $this->actingAs($this->user)->assertTrail(route('trip-planner.history'), ['Trang chủ', 'Lịch trình', 'Lịch sử chuyến đi']);
    }

    public function test_home_has_no_breadcrumb(): void
    {
        $this->get('/')->assertOk()->assertDontSee('aria-label="Breadcrumb"', false);
    }

    public function test_undeclared_page_falls_back_to_its_title(): void
    {
        $this->actingAs($this->user)->assertTrail('/my-packages', ['Trang chủ', 'Gói của tôi']);
    }

    public function test_special_characters_are_escaped_once(): void
    {
        $id = $this->packageId('PLUS100');
        Package::whereKey($id)->update(['name' => 'A & <b>B</b>']);

        $this->get("/packages/$id")->assertSee('Gói A &amp; &lt;b&gt;B&lt;/b&gt;</span>', false);
    }

    private function assertTrail(string $url, array $expected): void
    {
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<nav aria-label="Breadcrumb".*?</nav>#s', $html, $nav), $url);

        preg_match_all('#<(?:a|span aria-current="page")[^>]*>([^<]*)</#', $nav[0], $labels);
        $this->assertSame($expected, $labels[1], $url);
        $this->assertSame(1, substr_count($nav[0], 'aria-current="page"'), $url);
    }
}
