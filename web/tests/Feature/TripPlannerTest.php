<?php

namespace Tests\Feature;

use Tests\TestCase;

class TripPlannerTest extends TestCase
{
    private function tripData(array $overrides = []): array
    {
        return array_replace([
            'start' => 'TP Hồ Chí Minh',
            'destination' => 'Đà Lạt',
            'vehicle' => 'vf8',
            'battery' => 80,
        ], $overrides);
    }

    private function resultUrl(array $overrides = []): string
    {
        return route(
            'trip-planner.result',
            $this->tripData($overrides)
        );
    }

    public function test_trip_planner_form_can_be_displayed(): void
    {
        $response = $this->get(route('trip-planner'));

        $response->assertStatus(200);
        $response->assertViewIs('trip-planner');
    }

    public function test_valid_trip_information_displays_result(): void
    {
        $response = $this->get($this->resultUrl());

        $response->assertStatus(200);
        $response->assertViewIs('trip-planner-result');
        $response->assertSee('TP Hồ Chí Minh');
        $response->assertSee('Đà Lạt');
        $response->assertSee('VinFast VF 8');
    }

    public function test_empty_start_is_rejected(): void
    {
        $response = $this->get(
            $this->resultUrl(['start' => ''])
        );

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee('Vui lòng nhập điểm xuất phát.');
    }

    public function test_empty_destination_is_rejected(): void
    {
        $response = $this->get(
            $this->resultUrl(['destination' => ''])
        );

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee('Vui lòng nhập điểm đến.');
    }

    public function test_same_start_and_destination_are_rejected(): void
    {
        $response = $this->get(
            $this->resultUrl([
                'destination' => 'TP Hồ Chí Minh',
            ])
        );

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee(
            'Điểm đến phải khác điểm xuất phát.'
        );
    }

    public function test_invalid_vehicle_is_rejected(): void
    {
        $response = $this->get(
            $this->resultUrl(['vehicle' => 'invalid'])
        );

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee('Loại xe điện không hợp lệ.');
    }

    public function test_battery_above_100_is_rejected(): void
    {
        $response = $this->get(
            $this->resultUrl(['battery' => 120])
        );

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee(
            'Mức pin không được vượt quá 100%.'
        );
    }

    public function test_negative_battery_is_rejected(): void
    {
        $response = $this->get(
            $this->resultUrl(['battery' => -10])
        );

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee(
            'Mức pin không được nhỏ hơn 0%.'
        );
    }

    public function test_empty_battery_is_rejected(): void
    {
        $response = $this->get(
            $this->resultUrl(['battery' => ''])
        );

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee(
            'Vui lòng nhập mức pin hiện tại.'
        );
    }

    public function test_non_integer_battery_is_rejected(): void
    {
        $response = $this->get(
            $this->resultUrl(['battery' => 80.5])
        );

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee('Mức pin phải là số nguyên.');
    }

    public function test_zero_battery_passes_input_validation(): void
    {
        $response = $this->get(
            $this->resultUrl(['battery' => 0])
        );

        $response->assertStatus(200);
        $response->assertViewIs('trip-planner-result');
    }

    public function test_full_battery_passes_input_validation(): void
    {
        $response = $this->get(
            $this->resultUrl(['battery' => 100])
        );

        $response->assertStatus(200);
        $response->assertViewIs('trip-planner-result');
    }

    public function test_trip_history_can_be_displayed(): void
    {
        $response = $this->get(
            route('trip-planner.history')
        );

        $response->assertStatus(200);
        $response->assertViewIs('trip-planner-history');
    }

    public function test_result_contains_interactive_map(): void
    {
        $response = $this->get($this->resultUrl());

        $response->assertStatus(200);
        $response->assertSee('id="trip-map"', false);
        $response->assertSee('leaflet@1.9.4');
    }

    public function test_result_contains_history_link(): void
    {
        $response = $this->get($this->resultUrl());

        $response->assertStatus(200);
        $response->assertSee(route('trip-planner.history'));
    }

    public function test_error_contains_history_link(): void
    {
        $response = $this->get(
            $this->resultUrl(['battery' => 120])
        );

        $response->assertStatus(422);
        $response->assertSee(route('trip-planner.history'));
    }
}
