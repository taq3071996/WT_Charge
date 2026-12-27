<?php

namespace Tests\Feature\Shop;

use App\Models\Package;
use Tests\Feature\Order\OrderTestCase;

class CartTest extends OrderTestCase
{
    public function test_guest_must_log_in_and_admin_is_refused(): void
    {
        $this->get('/cart')->assertRedirect('/login');
        $this->post('/cart', ['package_id' => $this->packageId('PLUS100'), 'quantity' => 1])->assertRedirect('/login');

        $this->user->forceFill(['role' => 'admin'])->save();
        $this->actingAs($this->user)->get('/cart')->assertForbidden();
    }

    public function test_customer_adds_updates_and_removes_packages(): void
    {
        $plus = $this->packageId('PLUS100');
        $start = $this->packageId('START40');
        $this->actingAs($this->user);

        $this->post('/cart', ['package_id' => $plus, 'quantity' => 1])->assertRedirect('/cart');
        $this->post('/cart', ['package_id' => $start, 'quantity' => 1]);
        $this->post('/cart', ['package_id' => $start, 'quantity' => 1]);
        $this->assertEquals([$plus => 1, $start => 2], session('cart'));
        $this->get('/cart')->assertOk()->assertSeeText(['180 kWh', '700.000đ']);

        $this->patch("/cart/{$start}", ['quantity' => 3]);
        $this->assertSame(3, session('cart')[$start]);

        $this->delete("/cart/{$start}");
        $this->delete("/cart/{$plus}");
        $this->get('/cart')->assertSeeText('Giỏ hàng đang trống');
    }

    public function test_invalid_quantity_keeps_cart_unchanged(): void
    {
        $id = $this->packageId('PLUS100');
        $this->actingAs($this->user)->post('/cart', ['package_id' => $id, 'quantity' => 9]);

        foreach ([0, -1, 11, 'abc', null] as $quantity) {
            $this->patch("/cart/{$id}", ['quantity' => $quantity])->assertSessionHas('error');
        }
        $this->post('/cart', ['package_id' => $id, 'quantity' => 2])->assertSessionHas('error');

        $this->assertSame([$id => 9], session('cart'));
    }

    public function test_package_no_longer_sold_leaves_the_cart(): void
    {
        $id = $this->packageId('PLUS100');
        $this->actingAs($this->user)->post('/cart', ['package_id' => $id, 'quantity' => 1]);
        Package::whereKey($id)->update(['is_active' => false]);

        $this->get('/cart')->assertSeeText(['Có gói đã ngừng bán', 'Giỏ hàng đang trống']);
        $this->assertSame([], session('cart'));
        $this->post('/cart', ['package_id' => $id, 'quantity' => 1])->assertNotFound();
    }
}
