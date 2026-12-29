<?php

namespace Tests\Feature;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripSaveTest extends TestCase
{
    use RefreshDatabase;

    private function tripResult(User $user): array
    {
        return [
            'result_token' => 'test-result-token',
            'is_demo' => false,
            'user_id' => $user->id,
            'data' => [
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
            ],
            'stops' => [],
        ];
    }

    public function test_guest_cannot_save_trip(): void
    {
        $this->post(route('trip-planner.save'))
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_user_cannot_save_without_result(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('trip-planner.save'), [
                'result_token' => 'test-result-token',
            ])
            ->assertRedirect(route('trip-planner'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_user_cannot_save_demo_result(): void
    {
        $user = User::factory()->create();

        $result = $this->tripResult($user);
        $result['is_demo'] = true;

        $this->actingAs($user)
            ->withSession(['trip_planner_result' => $result])
            ->post(route('trip-planner.save'), [
                'result_token' => $result['result_token'],
            ])
            ->assertRedirect(route('trip-planner'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_user_can_save_valid_trip(): void
    {
        $user = User::factory()->create();
        $result = $this->tripResult($user);

        $response = $this->actingAs($user)
            ->withSession(['trip_planner_result' => $result])
            ->post(route('trip-planner.save'), [
                'result_token' => $result['result_token'],
            ]);

        $this->assertDatabaseHas('trips', [
            'user_id' => $user->id,
            'origin_name' => 'TP Hồ Chí Minh',
            'destination_name' => 'Đà Lạt',
        ]);

        $trip = Trip::firstOrFail();

        $response->assertRedirect(
            route('trip-planner.detail', $trip->id)
        );

        $response->assertSessionMissing('trip_planner_result');
    }

    public function test_user_cannot_save_another_users_result(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $result = $this->tripResult($otherUser);

        $this->actingAs($user)
            ->withSession(['trip_planner_result' => $result])
            ->post(route('trip-planner.save'), [
                'result_token' => $result['result_token'],
            ])
            ->assertRedirect(route('trip-planner'));

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_user_cannot_save_same_result_twice(): void
    {
        $user = User::factory()->create();
        $result = $this->tripResult($user);

        $this->actingAs($user)
            ->withSession(['trip_planner_result' => $result])
            ->post(route('trip-planner.save'), [
                'result_token' => $result['result_token'],
            ]);

        $this->post(route('trip-planner.save'), [
            'result_token' => $result['result_token'],
        ])->assertRedirect(route('trip-planner'));

        $this->assertDatabaseCount('trips', 1);
    }

    public function test_web_save_does_not_clear_pwa_result(): void
    {
        $user = User::factory()->create();

        $webResult = $this->tripResult($user);
        $appResult = $this->tripResult($user);

        $appResult['result_token'] = 'app-result-token';
        $appResult['data']['destination_name'] = 'Vũng Tàu';

        $this->actingAs($user)
            ->withSession([
                'trip_planner_result' => $webResult,
                'app_trip_planner_result' => $appResult,
            ])
            ->post(route('trip-planner.save'), [
                'result_token' => $webResult['result_token'],
            ])
            ->assertSessionMissing('trip_planner_result')
            ->assertSessionHas('app_trip_planner_result', $appResult);

        $this->assertDatabaseHas('trips', [
            'user_id' => $user->id,
            'destination_name' => 'Đà Lạt',
        ]);
    }

    public function test_saved_trip_preserves_vehicle_name(): void
    {
        $user = User::factory()->create();
        $result = $this->tripResult($user);

        $result['data']['vehicle_name'] = 'VinFast VF 8';

        $this->actingAs($user)
            ->withSession(['trip_planner_result' => $result])
            ->post(route('trip-planner.save'), [
                'result_token' => $result['result_token'],
            ]);

        $this->assertDatabaseHas('trips', [
            'user_id' => $user->id,
            'vehicle_name' => 'VinFast VF 8',
        ]);

        $trip = Trip::firstOrFail();

        $this->get(route('trip-planner.detail', $trip->id))
            ->assertOk()
            ->assertSee('VinFast VF 8');

        $this->get(route('trip-planner.history'))
            ->assertOk()
            ->assertSee('VinFast VF 8');
    }

    public function test_trip_displays_vietnam_timezone(): void
    {
        config(['app.timezone' => 'UTC']);

        $user = User::factory()->create();
        $result = $this->tripResult($user);

        $this->actingAs($user)
            ->withSession(['trip_planner_result' => $result])
            ->post(route('trip-planner.save'), [
                'result_token' => $result['result_token'],
            ]);

        $trip = Trip::firstOrFail();
        $trip->created_at = '2026-12-28 20:00:00';
        $trip->save();

        $this->get(route('trip-planner.detail', $trip->id))
            ->assertOk()
            ->assertSee('29/12/2026 03:00');

        $this->get(route('trip-planner.history'))
            ->assertOk()
            ->assertSee('29/12/2026');
    }

    public function test_pwa_save_does_not_clear_web_result(): void
    {
        $user = User::factory()->create();

        $webResult = $this->tripResult($user);
        $appResult = $this->tripResult($user);

        $appResult['result_token'] = 'app-result-token';
        $appResult['data']['destination_name'] = 'Vũng Tàu';

        $this->actingAs($user)
            ->withSession([
                'trip_planner_result' => $webResult,
                'app_trip_planner_result' => $appResult,
            ])
            ->postJson('/api/app/trips', [
                'result_token' => $appResult['result_token'],
            ])
            ->assertCreated()
            ->assertSessionMissing('app_trip_planner_result')
            ->assertSessionHas('trip_planner_result', $webResult);

        $this->assertDatabaseHas('trips', [
            'user_id' => $user->id,
            'destination_name' => 'Vũng Tàu',
        ]);
    }

    public function test_web_cannot_save_without_token(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession([
                'trip_planner_result' => $this->tripResult($user),
            ])
            ->post(route('trip-planner.save'))
            ->assertRedirect(route('trip-planner'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_web_rejects_stale_result_token(): void
    {
        $user = User::factory()->create();
        $result = $this->tripResult($user);

        $this->actingAs($user)
            ->withSession(['trip_planner_result' => $result])
            ->post(route('trip-planner.save'), [
                'result_token' => 'old-result-token',
            ])
            ->assertRedirect(route('trip-planner'))
            ->assertSessionHas('error')
            ->assertSessionHas('trip_planner_result', $result);

        $this->assertDatabaseCount('trips', 0);

        $this->post(route('trip-planner.save'), [
            'result_token' => $result['result_token'],
        ]);

        $this->assertDatabaseCount('trips', 1);
    }

    public function test_pwa_cannot_save_without_token(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession([
                'app_trip_planner_result' => $this->tripResult($user),
            ])
            ->postJson('/api/app/trips')
            ->assertStatus(409);

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_pwa_rejects_stale_result_token(): void
    {
        $user = User::factory()->create();
        $result = $this->tripResult($user);

        $this->actingAs($user)
            ->withSession(['app_trip_planner_result' => $result])
            ->postJson('/api/app/trips', [
                'result_token' => 'old-result-token',
            ])
            ->assertStatus(409)
            ->assertSessionHas('app_trip_planner_result', $result);

        $this->assertDatabaseCount('trips', 0);

        $this->postJson('/api/app/trips', [
            'result_token' => $result['result_token'],
        ])->assertCreated();

        $this->assertDatabaseCount('trips', 1);
    }
}
