<?php

namespace Tests\Feature\Order;

use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use App\Services\Order\OrderService;
use App\Services\Order\PaymentService;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class OrderTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'charging.internal_keys' => ['quota' => 'khoa-quota', 'sessions' => 'khoa-sessions'],
            'charging.test_payment_enabled' => true,
            'charging.simulator_enabled' => true,
        ]);

        $this->seed(PackageSeeder::class);
        $this->user = $this->newUser('khach@wtcharge.test');
    }

    protected function newUser(string $email): User
    {
        $user = new User;
        $user->forceFill(['name' => 'Khách', 'email' => $email, 'password' => 'demo12345'])->save();

        return $user;
    }

    protected function packageId(string $code): int
    {
        return Package::where('code', $code)->firstOrFail()->id;
    }

    protected function buy(string $code, int $quantity = 1): Order
    {
        $order = app(OrderService::class)->create($this->user, [['package_id' => $this->packageId($code), 'quantity' => $quantity]]);
        $payments = app(PaymentService::class);
        $payments->confirm($payments->start($order), true);

        return $order->refresh();
    }

    protected function sessionData(array $override = []): array
    {
        return $override + [
            'session_code' => 'S-1',
            'user_id' => $this->user->id,
            'station_code' => 'HN-01',
            'kwh' => 12.5,
            'started_at' => now()->subMinutes(30)->toIso8601String(),
            'ended_at' => now()->toIso8601String(),
        ];
    }

    protected function postSession(array $override = [])
    {
        return $this->withHeader('X-Internal-Key', 'khoa-sessions')
            ->postJson('/api/internal/charging-sessions', $this->sessionData($override));
    }

    protected function getQuota(?int $userId = null)
    {
        return $this->withHeader('X-Internal-Key', 'khoa-quota')
            ->getJson('/api/internal/users/'.($userId ?? $this->user->id).'/quota');
    }
}
