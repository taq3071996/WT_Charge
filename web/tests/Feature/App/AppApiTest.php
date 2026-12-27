<?php

namespace Tests\Feature\App;

use App\Models\ChargingSession;
use App\Models\Order;
use App\Models\Vehicle;
use App\Services\Order\VnpayService;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Order\OrderTestCase;

/** API của App điện thoại. Core được giả lập, nên test chạy được mà không cần bật Core. */
class AppApiTest extends OrderTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['core.url' => 'http://core.test']);
    }

    private function fakeCore(array $responses = []): void
    {
        Http::preventStrayRequests();
        Http::fake($responses + ['core.test/api/my/active-session' => Http::response(['data' => null])]);
    }

    private function customer(array $override = []): array
    {
        return $override + ['name' => 'Khách', 'phone' => '0901234567', 'email' => 'a@b.vn', 'method' => 'test'];
    }

    public function test_web_account_logs_in_on_app(): void
    {
        $this->fakeCore();
        $this->getJson('/api/app/summary')->assertOk()->assertJsonPath('user', null);
        $this->postJson('/api/app/login', ['email' => 'khach@wtcharge.test', 'password' => 'sai'])->assertStatus(422);
        $this->postJson('/api/app/login', ['email' => 'KHACH@wtcharge.test', 'password' => 'demo12345'])->assertOk();
        $this->getJson('/api/app/summary')->assertJsonPath('user.id', $this->user->id)->assertJsonPath('core_online', true);
        $this->get('/account')->assertOk(); // cùng phiên đăng nhập với web
    }

    public function test_register_on_app_creates_customer(): void
    {
        $this->postJson('/api/app/register', [
            'name' => 'Khách Mới', 'email' => 'moi@wtcharge.test', 'password' => 'matkhau123',
            'password_confirmation' => 'matkhau123', 'terms' => true, 'role' => 'admin',
        ])->assertCreated();
        $this->assertDatabaseHas('users', ['email' => 'moi@wtcharge.test', 'role' => 'customer']);
    }

    public function test_guests_and_admins_are_limited(): void
    {
        foreach (['cart', 'vehicles', 'trips', 'charging-history', 'sessions/1'] as $path) {
            $this->getJson("/api/app/$path")->assertUnauthorized();
        }

        $this->user->forceFill(['role' => 'admin'])->save();
        $this->actingAs($this->user)->getJson('/api/app/cart')->assertForbidden();
        $this->getJson('/api/app/connectors/STN_001/1')->assertForbidden();
    }

    public function test_cart_checkout_adds_kwh(): void
    {
        $this->fakeCore();
        $this->actingAs($this->user);
        $id = $this->packageId('START40');
        $this->postJson('/api/app/cart', ['package_id' => $id, 'quantity' => 11])->assertStatus(422);
        $total = $this->postJson('/api/app/cart', ['package_id' => $id, 'quantity' => 2])->assertJsonPath('count', 2)->json('total');

        $this->postJson('/api/app/checkout', $this->customer(['total' => 1]))->assertStatus(409);
        $this->postJson('/api/app/checkout', $this->customer(['total' => $total]))->assertCreated()->assertJsonPath('order.status', 'paid');
        $this->getJson('/api/app/summary')->assertJsonPath('remaining_kwh', 80)->assertJsonPath('cart_count', 0);
        $this->assertSame(1, Order::count());
    }

    public function test_vnpay_returns_to_app(): void
    {
        config(['vnpay.tmn_code' => 'TESTCODE', 'vnpay.hash_secret' => 'khoa-bi-mat-test', 'vnpay.confirm_on_return' => true]);
        $this->actingAs($this->user);
        $total = $this->postJson('/api/app/cart', ['package_id' => $this->packageId('START40'), 'quantity' => 1])->json('total');
        $response = $this->postJson('/api/app/checkout', $this->customer(['total' => $total, 'method' => 'vnpay']))->assertCreated();

        parse_str((string) parse_url($response->json('redirect'), PHP_URL_QUERY), $sent);
        $this->assertSame(route('app.vnpay.return'), $sent['vnp_ReturnUrl']);
        $vnpay = app(VnpayService::class);
        $this->assertTrue($vnpay->hasValidSignature($sent));

        $data = ['vnp_Amount' => $sent['vnp_Amount'], 'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00', 'vnp_TxnRef' => $sent['vnp_TxnRef']];
        $code = $response->json('order.code');
        $this->get('/api/app/vnpay/return?'.http_build_query($data).'&vnp_SecureHash=sai')->assertRedirect('/app/#/orders');
        $this->assertSame('pending', Order::firstWhere('code', $code)->status);
        $this->get('/api/app/vnpay/return?'.http_build_query($data).'&vnp_SecureHash='.$vnpay->sign($data))->assertRedirect("/app/#/order/$code");
        $this->assertSame('paid', Order::firstWhere('code', $code)->status);
    }

    public function test_start_sends_signed_in_user_and_own_vehicle_to_core(): void
    {
        $this->fakeCore(['core.test/api/sessions' => Http::response(['data' => ['id' => 7]], 201)]);
        $mine = Vehicle::create(['user_id' => $this->user->id, 'name' => 'VF 8', 'battery_kwh' => 87.7, 'consumption_kwh_per_100km' => 18]);
        $other = Vehicle::create(['user_id' => $this->newUser('khac@wtcharge.test')->id, 'name' => 'VF 9', 'battery_kwh' => 123, 'consumption_kwh_per_100km' => 20]);
        $body = ['station_code' => 'STN_001', 'connector' => 1, 'idempotency_key' => 'k'];

        $this->actingAs($this->user->refresh())->postJson('/api/app/sessions', $body + ['vehicle_id' => $other->id])->assertNotFound();
        $this->postJson('/api/app/sessions', $body + ['vehicle_id' => $mine->id])->assertCreated()->assertJsonPath('data.id', 7);
        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            $user = json_decode(base64_decode($request->header('X-App-User')[0]), true);

            return $user['id'] === $this->user->id && $user['battery_kwh'] === 87.7
                && $request->header('X-App-Key')[0] === hash_hmac('sha256', 'wt-charge-app-gateway', 'khoa-sessions');
        });
    }

    public function test_app_still_works_when_core_is_off(): void
    {
        $this->fakeCore(['core.test/*' => Http::failedConnection()]);
        $this->actingAs($this->user)->getJson('/api/app/summary')->assertOk()->assertJsonPath('core_online', false);
        $this->getJson('/api/app/stations')->assertOk()->assertJsonPath('live', false);
        $this->getJson('/api/app/connectors/STN_001/1')->assertStatus(503);
    }

    public function test_vehicles_and_sessions_of_others_are_hidden(): void
    {
        $this->buy('START40');
        $session = $this->postSession(['kwh' => 5])->assertOk();
        $id = ChargingSession::firstWhere('session_code', $session->json('session_code'))->id;
        $this->actingAs($this->user)->getJson("/api/app/charging-history/$id")->assertOk();

        $vehicle = Vehicle::create(['user_id' => $this->user->id, 'name' => 'VF 8', 'battery_kwh' => 87.7, 'consumption_kwh_per_100km' => 18]);
        $this->actingAs($this->newUser('khac@wtcharge.test'))->getJson("/api/app/charging-history/$id")->assertNotFound();
        $this->deleteJson("/api/app/vehicles/$vehicle->id")->assertNotFound();
    }
}
