<?php

namespace Tests\Feature\Order;

use App\Models\ChargingSession;
use App\Models\Station;

class SimulatorTest extends OrderTestCase
{
    public function test_simulator_uses_internal_api_and_double_click_is_safe(): void
    {
        $this->buy('START40');
        Station::create(['code' => 'HN-01', 'name' => 'Trạm HN', 'province' => 'Hà Nội', 'region' => 'Bắc', 'lat' => 21, 'lng' => 105, 'power_kw' => 60]);
        $this->actingAs($this->user)->get('/demo/charging')->assertOk()->assertSee('Mô phỏng phiên sạc');

        $form = ['session_code' => 'SIM-1', 'station_code' => 'HN-01', 'kwh' => 5];
        $this->from('/demo/charging')->post('/demo/charging', $form)->assertRedirect('/demo/charging')->assertSessionHas('result.remaining_kwh', 35);
        $this->from('/demo/charging')->post('/demo/charging', $form)->assertRedirect('/demo/charging');

        $this->assertSame(1, ChargingSession::count());
        $this->assertNotNull(ChargingSession::first()->station_id);

        config(['charging.simulator_enabled' => false]);
        $this->get('/demo/charging')->assertNotFound();
    }

    public function test_simulator_uses_shared_layout_and_shows_errors(): void
    {
        Station::create(['code' => 'HN-01', 'name' => 'Trạm HN', 'province' => 'Hà Nội', 'region' => 'Bắc', 'lat' => 21, 'lng' => 105, 'power_kw' => 60]);

        $this->actingAs($this->user)->get('/demo/charging')->assertOk()
            ->assertSee('Menu chính')->assertSee(route('packages.index'))->assertSee('Đăng xuất')->assertSee('Trạm HN');

        $this->from('/demo/charging')->followingRedirects()
            ->post('/demo/charging', ['session_code' => 'SIM-2', 'station_code' => 'HN-01', 'kwh' => 0])
            ->assertOk()->assertSee('kwh-error');
    }
}
