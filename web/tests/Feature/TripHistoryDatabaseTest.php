<?php

namespace Tests\Feature;

use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripHistoryDatabaseTest extends TestCase
{
    use RefreshDatabase;

    private function createTrip(
        User $user,
        array $overrides = []
    ): Trip {
        $vehicle = Vehicle::create([
            'user_id' => $user->id,
            'name' => 'VinFast VF 8',
            'battery_kwh' => 87.7,
            'consumption_kwh_per_100km' => 20,
        ]);

        return Trip::create(array_replace([
            'user_id' => $user->id,
            'vehicle_id' => $vehicle->id,
            'origin_name' => 'TP Hồ Chí Minh',
            'origin_lat' => 10.7769,
            'origin_lng' => 106.7009,
            'destination_name' => 'Đà Lạt',
            'destination_lat' => 11.9404,
            'destination_lng' => 108.4583,
            'battery_kwh' => 87.7,
            'consumption_kwh_per_100km' => 20,
            'start_battery_percent' => 80,
            'feasible' => true,
            'total_distance_km' => 310,
            'driving_minutes' => 330,
            'charging_minutes' => 60,
            'total_charge_kwh' => 65,
            'arrival_battery_percent' => 20,
        ], $overrides));
    }

    public function test_history_displays_database_trip(): void
    {
        $user = User::factory()->create();

        $trip = $this->createTrip($user);

        $response = $this->actingAs($user)
            ->get(route('trip-planner.history'));

        $response->assertOk();
        $response->assertViewIs('trip-planner-history');
        $response->assertViewHas('isDemo', false);
        $response->assertSee('TP Hồ Chí Minh');
        $response->assertSee('Đà Lạt');
        $response->assertSee('VinFast VF 8');

        $this->assertDatabaseHas('trips', [
            'id' => $trip->id,
            'user_id' => $user->id,
            'destination_name' => 'Đà Lạt',
        ]);
    }

    public function test_history_only_displays_owned_trips(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->createTrip($user);

        $this->createTrip($otherUser, [
            'destination_name' => 'Phan Thiết',
        ]);

        $response = $this->actingAs($user)
            ->get(route('trip-planner.history'));

        $response->assertOk();
        $response->assertSee('Đà Lạt');
        $response->assertDontSee('Phan Thiết');

        $response->assertViewHas(
            'trips',
            fn ($trips) => count($trips) === 1
        );
    }

    public function test_history_is_empty_without_saved_trips(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('trip-planner.history'));

        $response->assertOk();
        $response->assertViewHas('isDemo', false);

        $response->assertViewHas(
            'trips',
            fn ($trips) => count($trips) === 0
        );
    }

    public function test_history_displays_newest_trip_first(): void
    {
        $user = User::factory()->create();

        $this->createTrip($user, [
            'destination_name' => 'Đà Lạt',
            'created_at' => now()->subDay(),
        ]);

        $this->createTrip($user, [
            'destination_name' => 'Vũng Tàu',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->get(route('trip-planner.history'));

        $response->assertOk();

        $response->assertViewHas(
            'trips',
            fn ($trips) =>
                count($trips) === 2 &&
                $trips[0]['destination_name'] === 'Vũng Tàu' &&
                $trips[1]['destination_name'] === 'Đà Lạt'
        );
    }

    public function test_user_can_view_owned_trip_detail(): void
    {
        $user = User::factory()->create();
        $trip = $this->createTrip($user);

        $response = $this->actingAs($user)
            ->get(route('trip-planner.detail', $trip->id));

        $response->assertOk();
        $response->assertViewIs('trip-planner-detail');
        $response->assertSee('Chi tiết chuyến đi');
        $response->assertSee('TP Hồ Chí Minh');
        $response->assertSee('Đà Lạt');
        $response->assertSee('VinFast VF 8');
        $response->assertSee('310 km');
    }

    public function test_user_cannot_view_another_users_trip(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $trip = $this->createTrip($otherUser);

        $this->actingAs($user)
            ->get(route('trip-planner.detail', $trip->id))
            ->assertNotFound();
    }

    public function test_guest_cannot_view_trip_detail(): void
    {
        $user = User::factory()->create();
        $trip = $this->createTrip($user);

        $this->get(route('trip-planner.detail', $trip->id))
            ->assertRedirect(route('login'));
    }

    public function test_nonexistent_trip_returns_not_found(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('trip-planner.detail', 999999))
            ->assertNotFound();
    }

    public function test_history_contains_saved_trip_detail_link(): void
    {
        $user = User::factory()->create();
        $trip = $this->createTrip($user);

        $this->actingAs($user)
            ->get(route('trip-planner.history'))
            ->assertOk()
            ->assertSee(
                route('trip-planner.detail', $trip->id)
            );
    }
}
