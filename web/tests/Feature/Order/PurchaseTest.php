<?php

namespace Tests\Feature\Order;

use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\UserPackage;

class PurchaseTest extends OrderTestCase
{
    public function test_full_purchase_flow_credits_kwh(): void
    {
        $this->actingAs($this->user);

        $code = $this->postJson('/api/orders', ['items' => [
            ['package_id' => $this->packageId('START40'), 'quantity' => 2],
            ['package_id' => $this->packageId('PLUS100'), 'quantity' => 1],
        ]])->assertCreated()->assertJsonPath('data.total_amount', 700000)->json('data.code');

        $this->getJson('/api/my/packages')->assertJsonPath('remaining_kwh', 0);

        $ref = $this->postJson("/api/orders/$code/payments")->assertCreated()->json('data.transaction_ref');
        $this->postJson("/api/payments/$ref/confirm", ['success' => true])->assertOk()
            ->assertJsonPath('data.status', 'success')->assertJsonPath('data.order.status', 'paid');

        $this->getJson('/api/my/packages')->assertJsonPath('remaining_kwh', 180)->assertJsonCount(3, 'data');
    }

    public function test_repeated_confirmation_credits_once(): void
    {
        $order = $this->buy('PLUS100');
        $ref = $order->payments()->value('transaction_ref');

        $this->actingAs($this->user);
        for ($i = 0; $i < 3; $i++) {
            $this->postJson("/api/payments/$ref/confirm", ['success' => true])->assertOk();
        }

        $this->assertSame(1, UserPackage::count());
        $this->getQuota()->assertJson(['max_kwh' => 100]);
    }

    public function test_failed_payment_credits_nothing_and_can_be_retried(): void
    {
        $this->actingAs($this->user);
        $code = $this->postJson('/api/orders', ['items' => [['package_id' => $this->packageId('START40'), 'quantity' => 1]]])->json('data.code');

        $first = $this->postJson("/api/orders/$code/payments")->json('data.transaction_ref');
        $this->postJson("/api/payments/$first/confirm", ['success' => false])->assertJsonPath('data.status', 'failed');
        $this->assertSame(0, UserPackage::count());

        // Báo "thành công" muộn cho giao dịch đã thất bại cũng không được cộng.
        $this->postJson("/api/payments/$first/confirm", ['success' => true])->assertJsonPath('data.status', 'failed');
        $this->assertSame(0, UserPackage::count());

        $second = $this->postJson("/api/orders/$code/payments")->json('data.transaction_ref');
        $this->assertNotSame($first, $second);
        $this->postJson("/api/payments/$second/confirm", ['success' => true])->assertJsonPath('data.order.status', 'paid');
        $this->assertSame(1, UserPackage::count());
    }

    public function test_old_order_keeps_price_after_package_changes(): void
    {
        $order = $this->buy('START40');
        Package::where('code', 'START40')->update(['price' => 1, 'kwh' => 1]);

        $this->assertSame(160000, $order->items()->first()->unit_price);
        $this->getQuota()->assertJson(['max_kwh' => 40]);
    }

    public function test_cannot_see_or_pay_order_of_another_user(): void
    {
        $order = $this->buy('START40');
        $payment = Payment::first();
        $this->actingAs($this->newUser('khac@wtcharge.test'));

        $this->getJson("/api/orders/{$order->code}")->assertNotFound();
        $this->postJson("/api/orders/{$order->code}/cancel")->assertNotFound();
        $this->postJson("/api/payments/{$payment->transaction_ref}/confirm", ['success' => true])->assertNotFound();
    }

    public function test_rejects_bad_orders(): void
    {
        $this->getJson('/api/orders')->assertUnauthorized();

        $this->actingAs($this->user);
        $this->postJson('/api/orders', ['items' => []])->assertStatus(422);
        $this->postJson('/api/orders', ['items' => [['package_id' => $this->packageId('START40'), 'quantity' => 0]]])->assertStatus(422);

        Package::where('code', 'START40')->update(['is_active' => false]);
        $this->postJson('/api/orders', ['items' => [['package_id' => $this->packageId('START40'), 'quantity' => 1]]])->assertStatus(422);
        $this->assertSame(0, Order::count());
    }

    public function test_cancelled_order_cannot_be_paid_and_paid_order_cannot_be_cancelled(): void
    {
        $this->actingAs($this->user);
        $code = $this->postJson('/api/orders', ['items' => [['package_id' => $this->packageId('START40'), 'quantity' => 1]]])->json('data.code');
        $ref = $this->postJson("/api/orders/$code/payments")->json('data.transaction_ref');
        $this->postJson("/api/orders/$code/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->postJson("/api/payments/$ref/confirm", ['success' => true])->assertStatus(422);
        $this->assertSame(0, UserPackage::count());

        $this->postJson("/api/orders/{$this->buy('START40')->code}/cancel")->assertStatus(422);
    }

    public function test_order_code_and_customer_info(): void
    {
        $this->actingAs($this->user);
        $items = [['package_id' => $this->packageId('START40'), 'quantity' => 1]];

        $order = $this->postJson('/api/orders', ['items' => $items, 'customer' => ['name' => 'Người Nhận', 'phone' => '0900000000']])
            ->assertCreated()->assertJsonPath('data.customer_name', 'Người Nhận')
            ->assertJsonPath('data.customer_email', $this->user->email)->json('data');
        $this->assertSame('WT-'.(1000 + $order['id']), $order['code']);

        $this->user->forceFill(['role' => 'admin'])->save();
        $this->postJson('/api/orders', ['items' => $items])->assertForbidden();
    }

    public function test_test_payment_can_be_switched_off(): void
    {
        config(['charging.test_payment_enabled' => false]);
        $payment = $this->buy('START40')->payments()->first();

        $this->actingAs($this->user)
            ->postJson("/api/payments/{$payment->transaction_ref}/confirm", ['success' => true])->assertForbidden();
    }
}
