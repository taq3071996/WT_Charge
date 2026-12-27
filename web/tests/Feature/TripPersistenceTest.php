<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use App\Services\TripPlanner\TripPersistenceService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private function tripData(array $overrides = []): array
    {
        return array_replace([
            'origin_name' => 'TP Hồ Chí Minh',
            'origin_lat' => 10.8231,
            'origin_lng' => 106.6297,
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
            'total_charge_kwh' => 25,
            'arrival_battery_percent' => 37.8,
        ], $overrides);
    }

    public function test_service_saves_trip(): void
    {
        $user = User::factory()->create();

        $trip = app(TripPersistenceService::class)
            ->save($user, $this->tripData());

        $this->assertDatabaseHas('trips', [
            'id' => $trip->id,
            'user_id' => $user->id,
            'origin_name' => 'TP Hồ Chí Minh',
            'destination_name' => 'Đà Lạt',
            'feasible' => true,
        ]);
    }

    public function test_service_saves_infeasible_trip(): void
    {
        $user = User::factory()->create();

        $trip = app(TripPersistenceService::class)
            ->save($user, $this->tripData([
                'start_battery_percent' => 5,
                'feasible' => false,
                'reason' => 'Mức pin không đủ.',
                'total_distance_km' => null,
                'driving_minutes' => null,
                'charging_minutes' => null,
                'total_charge_kwh' => null,
                'arrival_battery_percent' => null,
            ]));

        $this->assertFalse($trip->feasible);

        $this->assertDatabaseHas('trips', [
            'id' => $trip->id,
            'feasible' => false,
            'reason' => 'Mức pin không đủ.',
        ]);
    }

    public function test_service_saves_trip_with_owned_vehicle(): void
    {
        $user = User::factory()->create();

        $vehicle = Vehicle::create([
            'user_id' => $user->id,
            'name' => 'VinFast VF 8',
            'battery_kwh' => 87.7,
            'consumption_kwh_per_100km' => 20,
        ]);

        $trip = app(TripPersistenceService::class)
            ->save($user, $this->tripData([
                'vehicle_id' => $vehicle->id,
            ]));

        $this->assertEquals(
            $vehicle->id,
            $trip->vehicle_id
        );

        $this->assertEquals(
            'VinFast VF 8',
            $trip->vehicle->name
        );
    }

    public function test_service_rejects_another_users_vehicle(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $vehicle = Vehicle::create([
            'user_id' => $otherUser->id,
            'name' => 'Tesla Model 3',
            'battery_kwh' => 60,
            'consumption_kwh_per_100km' => 15,
        ]);

        try {
            app(TripPersistenceService::class)
                ->save($user, $this->tripData([
                    'vehicle_id' => $vehicle->id,
                ]));

            $this->fail('Expected vehicle ownership rejection.');
        } catch (ModelNotFoundException $exception) {
            $this->assertDatabaseCount('trips', 0);
        }
    }

    public function test_saved_trip_appears_in_history(): void
    {
        $user = User::factory()->create();

        app(TripPersistenceService::class)
            ->save($user, $this->tripData());

        $this->actingAs($user)
            ->get(route('trip-planner.history'))
            ->assertOk()
            ->assertSee('Đà Lạt')
            ->assertViewHas('isDemo', false);
    }

    private function createStation(string $code): \App\Models\Station
    {
        return \App\Models\Station::create([
            'code' => $code,
            'name' => 'Trạm sạc kiểm thử ' . $code,
            'province' => 'Đồng Nai',
            'region' => 'south',
            'lat' => 10.95,
            'lng' => 106.82,
            'power_kw' => 60,
            'total_ports' => 4,
            'available_ports' => 4,
            'status' => 'available',
        ]);
    }

    private function stopData(
        int $stationId,
        float $distance = 100
    ): array {
        return [
            'station_id' => $stationId,
            'distance_from_start_km' => $distance,
            'arrival_battery_percent' => 20,
            'departure_battery_percent' => 60,
            'charge_kwh' => 35.08,
            'charge_minutes' => 40,
        ];
    }

    public function test_service_saves_trip_with_charging_stop(): void
    {
        $user = User::factory()->create();
        $station = $this->createStation('TEST01');

        $trip = app(TripPersistenceService::class)
            ->save($user, $this->tripData(), [
                $this->stopData($station->id),
            ]);

        $this->assertCount(1, $trip->stops);

        $this->assertDatabaseHas('trip_stops', [
            'trip_id' => $trip->id,
            'station_id' => $station->id,
            'stop_order' => 1,
            'charge_minutes' => 40,
        ]);
    }

    public function test_service_preserves_charging_stop_order(): void
    {
        $user = User::factory()->create();

        $station1 = $this->createStation('TEST01');
        $station2 = $this->createStation('TEST02');

        $trip = app(TripPersistenceService::class)
            ->save($user, $this->tripData(), [
                $this->stopData($station1->id, 100),
                $this->stopData($station2->id, 220),
            ]);

        $this->assertCount(2, $trip->stops);

        $this->assertEquals(
            [1, 2],
            $trip->stops->pluck('stop_order')->all()
        );

        $this->assertEquals(
            [$station1->id, $station2->id],
            $trip->stops->pluck('station_id')->all()
        );
    }

    public function test_service_rolls_back_when_stop_save_fails(): void
    {
        $user = User::factory()->create();
        $station = $this->createStation('TEST01');

        try {
            app(TripPersistenceService::class)
                ->save($user, $this->tripData(), [
                    $this->stopData($station->id),
                    $this->stopData(999999, 220),
                ]);

            $this->fail('Expected database exception.');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertDatabaseCount('trips', 0);
            $this->assertDatabaseCount('trip_stops', 0);
        }
    }
}
