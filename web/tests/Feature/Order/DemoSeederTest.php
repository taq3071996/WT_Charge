<?php

namespace Tests\Feature\Order;

use App\Models\ChargingSession;
use App\Models\Junction;
use App\Models\Order;
use App\Models\Road;
use App\Models\Station;
use App\Models\User;
use App\Models\UserPackage;
use App\Services\Order\QuotaService;
use Database\Seeders\DatabaseSeeder;

class DemoSeederTest extends OrderTestCase
{
    public function test_demo_data_is_consistent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class); // chạy lại không tạo trùng

        $left = fn (string $name) => app(QuotaService::class)->remaining(User::where('email', "$name@wtcharge.test")->value('id'));
        $this->assertSame([82.5, 217.4, 0.0, 0.0], array_map($left, ['an', 'binh', 'chi', 'dung']));
        $this->assertSame(['cancelled' => 1, 'paid' => 5, 'pending' => 2],
            Order::toBase()->selectRaw('status, count(*) as n')->groupBy('status')->orderBy('status')->pluck('n', 'status')->all());

        $this->assertSame([100, 40, 205], [Station::count(), Junction::count(), Road::count()]);

        // Đối soát: kWh đã mua - kWh đã trừ = kWh còn trong các gói.
        $this->assertEqualsWithDelta(
            UserPackage::sum('kwh_total') - ChargingSession::sum('kwh_deducted'), UserPackage::sum('kwh_remaining'), 0.0005);

        $this->artisan('demo:flow')->assertSuccessful();
        $this->assertSame(8, Order::count());
    }
}
