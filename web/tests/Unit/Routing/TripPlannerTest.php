<?php

namespace Tests\Unit\Routing;

use App\Services\Routing\Dijkstra;
use App\Services\Routing\Graph;
use App\Services\Routing\TripPlanner;
use PHPUnit\Framework\TestCase;

class TripPlannerTest extends TestCase
{
    /** @param  list<array{string, string, float}>  $roads  chạy 60 km/h nên số phút bằng số km */
    private function plan(array $roads, array $stations, float $percent, float $battery = 42, float $consumption = 15): array
    {
        $graph = new Graph;
        foreach ($roads as [$a, $b, $km]) {
            $graph->addRoad($a, $b, $km, $km);
        }

        return (new TripPlanner(new Dijkstra))->plan($graph, $stations, 'A', 'Z', $battery, $consumption, $percent);
    }

    /** Ví dụ trong mô tả đề tài: 42 kWh, 15 kWh/100 km, 100% pin, 300 km, trạm 60 kW ở km 190. */
    public function test_matches_example_in_project_description(): void
    {
        $trip = $this->plan([['A', 'S', 190], ['S', 'Z', 110]], ['S' => 60], 100);

        $this->assertTrue($trip['feasible']);
        $this->assertEquals(300, $trip['total_distance_km']);
        $this->assertCount(1, $trip['stops']);
        $this->assertEqualsWithDelta(32.14, $trip['stops'][0]['arrival_battery_percent'], 0.01);
        $this->assertEqualsWithDelta(20.1, $trip['total_charge_kwh'], 0.001);
        $this->assertSame(20, $trip['charging_minutes']);
        $this->assertEqualsWithDelta(40.71, $trip['arrival_battery_percent'], 0.01);
        $this->assertSame(['A', 'S', 'Z'], $trip['route_codes']);
    }

    public function test_drives_straight_through_when_battery_is_enough(): void
    {
        $trip = $this->plan([['A', 'S', 50], ['S', 'Z', 50]], ['S' => 60], 80);

        $this->assertSame([], $trip['stops']);
        $this->assertEquals(0, $trip['total_charge_kwh']);
        $this->assertSame(['A', 'S', 'Z'], $trip['route_codes']);
    }

    /** Trạm nhanh dài hơn 20 km (20 phút) nhưng sạc nhanh hơn nhiều so với trạm 11 kW. */
    public function test_accepts_a_detour_when_total_time_is_shorter(): void
    {
        $roads = [['A', 'SLOW', 100], ['SLOW', 'Z', 100], ['A', 'FAST', 110], ['FAST', 'Z', 110]];

        $trip = $this->plan($roads, ['SLOW' => 11, 'FAST' => 120], 60);
        $this->assertSame('FAST', $trip['stops'][0]['code']);

        $trip = $this->plan($roads, ['SLOW' => 120, 'FAST' => 120], 60);
        $this->assertSame('SLOW', $trip['stops'][0]['code']);
    }

    /** 42 kWh, 15 kWh/100 km: từ 80% xuống 15% đi được đúng 182 km. */
    public function test_reserve_boundary_is_exact(): void
    {
        $this->assertTrue($this->plan([['A', 'Z', 182]], [], 80)['feasible']);
        $this->assertFalse($this->plan([['A', 'Z', 182.1]], [], 80)['feasible']);
    }

    public function test_same_trip_changes_with_vehicle_and_battery(): void
    {
        $roads = [['A', 'S1', 60], ['S1', 'S2', 140], ['S2', 'Z', 140]];
        $stations = ['S1' => 60, 'S2' => 60];

        $this->assertCount(2, $this->plan($roads, $stations, 60)['stops']);
        $this->assertCount(1, $this->plan($roads, $stations, 60, 123, 25)['stops']);
        $this->assertCount(0, $this->plan($roads, $stations, 100, 123, 25)['stops']);
    }

    public function test_explains_why_trip_is_not_possible(): void
    {
        $roads = [['A', 'S', 100], ['S', 'Z', 300]];

        $this->assertStringContainsString('dự phòng 15%', $this->plan($roads, ['S' => 60], 15)['reason']);
        $this->assertStringContainsString('trong tầm này', $this->plan($roads, ['S' => 60], 20)['reason']);
        $this->assertStringContainsString('182 km', $this->plan($roads, ['S' => 60], 100)['reason']);
        $this->assertStringContainsString('Không tìm thấy đường đi', $this->plan([['A', 'S', 1], ['Z', 'Y', 1]], [], 100)['reason']);
    }
}
