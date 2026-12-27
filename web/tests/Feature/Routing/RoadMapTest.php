<?php

namespace Tests\Feature\Routing;

use App\Services\Routing\Dijkstra;
use App\Services\Routing\RoadMap;
use App\Services\Routing\TripPlanner;
use Database\Seeders\MapDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Chạy trên 100 trạm, 40 nút giao và 205 đoạn đường thật của dự án. */
class RoadMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MapDataSeeder::class);
    }

    /** Khớp bảng đối chiếu của Nhi (docs/dataset-report-nhi.md). */
    public function test_matches_known_distances(): void
    {
        $map = new RoadMap;
        $file = fopen(database_path('data/calibration_20_pairs.csv'), 'r');
        fgetcsv($file);
        $checked = 0;

        while ($row = fgetcsv($file)) {
            preg_match_all('/JNC_\w+/', $row[0], $codes);
            [$from, $to] = $codes[0];
            $this->assertEqualsWithDelta((float) $row[1], (new Dijkstra)->run($map->graph, $from)->km($to), 0.11, $row[0]);
            $checked++;
        }

        $this->assertSame(20, $checked);
    }

    public function test_separates_free_and_busy_stations_and_skips_maintenance(): void
    {
        $map = new RoadMap;

        foreach ($map->stations as $station) {
            $this->assertSame('available', $station->status);
            $this->assertGreaterThan(0, $station->available_ports);
        }
        $this->assertSame([58, 18], [count($map->stations), count($map->busyStations)]);
        $this->assertNotContains('maintenance', array_column($map->busyStations, 'status'));
    }

    public function test_battery_never_drops_below_reserve(): void
    {
        $map = new RoadMap;
        $power = array_map(fn ($station) => $station->power_kw, $map->stations);
        $planner = new TripPlanner(new Dijkstra);
        $feasible = 0;

        foreach ([['JNC_HCM_01', 'JNC_LD_01'], ['JNC_HN_01', 'JNC_HP_01'], ['JNC_HCM_03', 'JNC_CM_01'], ['JNC_DN_01', 'JNC_KH_01'], ['JNC_HN_01', 'JNC_HCM_01']] as [$from, $to]) {
            foreach ([[42, 15], [123, 25]] as [$battery, $consumption]) {
                foreach ([20, 60, 100] as $percent) {
                    $trip = $planner->plan($map->graph, $power, $from, $to, $battery, $consumption, $percent);
                    if (! $trip['feasible']) {
                        $this->assertNotEmpty($trip['reason']);

                        continue;
                    }

                    $feasible++;
                    foreach ([...array_column($trip['stops'], 'arrival_battery_percent'), $trip['arrival_battery_percent']] as $level) {
                        $this->assertGreaterThanOrEqual(15, $level, "$from $to $battery $percent");
                    }
                    // Tổng km phải bằng tổng các đoạn đường đi qua.
                    $energy = $trip['total_distance_km'] * $consumption / 100;
                    $this->assertEqualsWithDelta($energy, ($percent - $trip['arrival_battery_percent']) / 100 * $battery + $trip['total_charge_kwh'], 0.05);
                }
            }
        }

        $this->assertGreaterThan(10, $feasible);
    }

    public function test_connects_a_city_to_the_network(): void
    {
        $map = new RoadMap;
        $map->addPoint('START', 'TP Hồ Chí Minh', 10.7769, 106.7009);
        $map->addPoint('END', 'Đà Lạt', 11.9404, 108.4583);

        $this->assertCount(3, $map->graph->edgesFrom('START'));
        $this->assertTrue((new Dijkstra)->run($map->graph, 'START')->reaches('END'));
    }
}
