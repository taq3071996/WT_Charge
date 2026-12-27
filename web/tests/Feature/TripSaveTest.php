<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripSaveTest extends TestCase
{
    use RefreshDatabase;

    private function tripResult(User $user): array
    {
        return [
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
            ->post(route('trip-planner.save'))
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
            ->post(route('trip-planner.save'))
            ->assertRedirect(route('trip-planner'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_user_can_save_valid_trip(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->withSession([
                'trip_planner_result' => $this->tripResult($user),
            ])
            ->post(route('trip-planner.save'));

        $this->assertDatabaseHas('trips', [
            'user_id' => $user->id,
            'origin_name' => 'TP Hồ Chí Minh',
            'destination_name' => 'Đà Lạt',
        ]);

        $trip = \App\Models\Trip::firstOrFail();

        $response->assertRedirect(
            route('trip-planner.detail', $trip->id)
        );

        $response->assertSessionMissing('trip_planner_result');
    }

    public function test_user_cannot_save_another_users_result(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($user)
            ->withSession([
                'trip_planner_result' => $this->tripResult($otherUser),
            ])
            ->post(route('trip-planner.save'))
            ->assertRedirect(route('trip-planner'));

        $this->assertDatabaseCount('trips', 0);
    }

    public function test_user_cannot_save_same_result_twice(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession([
                'trip_planner_result' => $this->tripResult($user),
            ])
            ->post(route('trip-planner.save'));

        $this->post(route('trip-planner.save'))
            ->assertRedirect(route('trip-planner'));

        $this->assertDatabaseCount('trips', 1);
    }
}