<?php

namespace Tests\Feature;

use App\Models\Trip;
use App\Models\User;
use Database\Seeders\MapDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Các trang lịch trình dùng header chung với trang chủ. */
class TripLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_trip_page_has_the_shared_menu(): void
    {
        $this->seed(MapDataSeeder::class);
        $user = User::factory()->create();
        $input = ['start' => 'TP Hồ Chí Minh', 'destination' => 'Đà Lạt', 'vehicle' => 'vf9', 'battery' => 60];

        $this->actingAs($user)->get(route('trip-planner.result', $input))->assertOk();
        $this->followingRedirects()->post(route('trip-planner.save'), [
        'result_token' => session('trip_planner_result.result_token'),
        ])->assertOk()->assertSee('Đã lưu chuyến đi thành công.');

        foreach ([
            route('trip-planner') => 200,
            route('trip-planner.result', $input) => 200,
            route('trip-planner.result', ['battery' => 120] + $input) => 422,
            route('trip-planner.history') => 200,
            route('trip-planner.detail', Trip::sole()) => 200,
        ] as $url => $status) {
            $response = $this->get($url)->assertStatus($status)
                ->assertSee('aria-current="page"', false)
                ->assertSee('href="'.route('packages.index').'"', false)
                ->assertSee('href="'.route('stations.index').'"', false)
                ->assertSee('href="'.route('account').'"', false);

            $this->assertSame(1, substr_count($response->getContent(), '<header'), $url);
        }
    }
}
