<?php

namespace Tests\Feature;

use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\MapDataSeeder;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Trang lịch trình dùng kết quả của thuật toán tìm đường. */
class TripRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MapDataSeeder::class, PackageSeeder::class]);
    }

    private function trip(array $overrides = [])
    {
        return $this->get(route('trip-planner.result', $overrides + [
            'start' => 'TP Hồ Chí Minh',
            'destination' => 'Đà Lạt',
            'vehicle' => 'vf9',
            'battery' => 60,
        ]));
    }

    private function vehicle(User $user): Vehicle
    {
        return Vehicle::create(['user_id' => $user->id, 'name' => 'Xe nhỏ của tôi', 'battery_kwh' => 42, 'consumption_kwh_per_100km' => 15]);
    }

    public function test_result_depends_on_battery_and_vehicle(): void
    {
        $full = $this->trip(['battery' => 100])->assertOk();
        $low = $this->trip(['battery' => 60])->assertOk();
        $small = $this->trip(['vehicle' => 'vf5'])->assertOk();

        $this->assertLessThan($low['trip']['total_charge_kwh'], $full['trip']['total_charge_kwh']);
        $this->assertGreaterThan(count($low['stops']), count($small['stops']));
    }

    public function test_route_follows_the_chosen_places(): void
    {
        $response = $this->trip(['start' => 'Hà Nội', 'destination' => 'Hải Phòng'])->assertOk();
        $route = $response['route'];

        $this->assertSame('Hà Nội', $route[0]['name']);
        $this->assertSame('Hải Phòng', end($route)['name']);
        foreach ($route as $point) {
            $this->assertGreaterThan(20, $point['lat']); // không đi vòng vào miền Nam
        }
    }

    public function test_package_covers_the_energy_needed(): void
    {
        $response = $this->trip()->assertOk();

        $this->assertGreaterThanOrEqual($response['trip']['total_charge_kwh'], $response['suggestedPackage']->kwh);
        $response->assertSee($response['suggestedPackage']->name);
    }

    public function test_no_package_is_suggested_when_no_charge_is_needed(): void
    {
        $this->trip(['start' => 'Đà Nẵng', 'destination' => 'Hội An', 'battery' => 90])
            ->assertOk()
            ->assertSee('không cần dừng sạc')
            ->assertDontSee('Gói sạc đề xuất');
    }

    public function test_low_battery_is_explained(): void
    {
        $this->trip(['battery' => 15])
            ->assertOk()
            ->assertSee('Chưa lập được lịch trình')
            ->assertSee('Hãy sạc trước khi đi')
            ->assertDontSee('Tổng thời gian');
    }

    /** Mọi trạm ở Hà Tĩnh, Quảng Bình đều bận hoặc bảo trì, nên tuyến Bắc - Trung phải dùng trạm bận. */
    public function test_busy_stations_are_a_last_resort_with_a_warning(): void
    {
        $this->trip()->assertOk()->assertDontSee('Trạm đang bận');

        $response = $this->trip(['start' => 'Hà Nội', 'destination' => 'Huế', 'vehicle' => 'vf8'])
            ->assertOk()
            ->assertSee('Trạm đang bận');
        $this->assertContains(true, array_column($response['stops'], 'busy'));
    }

    public function test_place_names_are_matched_loosely(): void
    {
        $this->trip(['start' => 'hồ chí  minh', 'destination' => 'da lat'])->assertOk()->assertSee('value="TP Hồ Chí Minh"', false);
        $this->trip(['start' => 'Hồ Chí Minh', 'destination' => 'TP Hồ Chí Minh'])->assertStatus(422)->assertSee('Điểm đến phải khác điểm xuất phát.');
        $this->trip(['start' => 'Paris'])->assertStatus(422)->assertSee('Vui lòng chọn một địa chỉ trong danh sách gợi ý.');
    }

    public function test_user_can_plan_with_own_vehicle_and_save(): void
    {
        $user = User::factory()->create();
        $vehicle = $this->vehicle($user);

        $this->actingAs($user)->get(route('trip-planner'))->assertOk()->assertSee('Xe nhỏ của tôi');

        $response = $this->trip(['vehicle' => "mine-$vehicle->id"])->assertOk()->assertSee('Xe nhỏ của tôi');
        $this->post(route('trip-planner.save'), [
        'result_token' => session('trip_planner_result.result_token'),
        ])->assertRedirect();

        $trip = Trip::with('stops')->sole();
        $this->assertSame($vehicle->id, $trip->vehicle_id);
        $this->assertSame(42.0, $trip->battery_kwh);
        $this->assertEquals($response['trip']['total_distance_km'], $trip->total_distance_km);
        $this->assertCount(count($response['stops']), $trip->stops);
        $this->assertNotEmpty($trip->stops);
        $this->get(route('trip-planner.detail', $trip))->assertOk()->assertSee('Điểm dừng 1');
    }

    public function test_other_peoples_vehicles_cannot_be_used(): void
    {
        $vehicle = $this->vehicle(User::factory()->create());

        $this->trip(['vehicle' => "mine-$vehicle->id"])->assertStatus(422)->assertDontSee('Xe nhỏ của tôi');
        $this->actingAs(User::factory()->create());
        $this->trip(['vehicle' => "mine-$vehicle->id"])->assertStatus(422);
    }

    public function test_guest_result_is_not_kept_for_saving(): void
    {
        $this->trip()->assertOk()->assertSessionMissing('trip_planner_result');
    }

    public function test_every_vehicle_model_has_specifications(): void
    {
        $this->assertEqualsCanonicalizing(
            collect(config('trip_vehicles'))->collapse()->keys()->all(),
            array_keys(config('trip_vehicle_specs'))
        );
    }

    /** Mọi cặp địa điểm phải có đường đi, và pin không xuống dưới 15%. */
    public function test_every_pair_of_places_gives_a_safe_answer(): void
    {
        $planning = app(\App\Services\TripPlanner\TripPlanningService::class);
        $names = collect(config('trip_locations'))->collapse()->keys();
        $vehicle = $planning->vehicles(null)['vf8'];

        foreach ($names as $i => $name) {
            $other = $names[($i + 17) % count($names)];
            $result = $planning->plan($planning->location($name), $planning->location($other), $vehicle, 80);

            $this->assertTrue($result['data']['feasible'], "$name - $other: {$result['data']['reason']}");
            foreach ([...array_column($result['stops'], 'arrival_battery_percent'), $result['data']['arrival_battery_percent']] as $level) {
                $this->assertGreaterThanOrEqual(15, $level, "$name - $other");
            }
        }
    }
}
