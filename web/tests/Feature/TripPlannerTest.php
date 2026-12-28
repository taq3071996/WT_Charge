<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class TripPlannerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\MapDataSeeder::class);
    }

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

    public function test_empty_vehicle_is_rejected(): void
    {
        $response = $this->get(
            $this->resultUrl(['vehicle' => ''])
        );

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee('Vui lòng chọn loại xe điện.');
    }

    public function test_start_exceeding_max_length_is_rejected(): void
    {
        $response = $this->get(
            $this->resultUrl(['start' => str_repeat('A', 151)])
        );

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee('Điểm xuất phát quá dài.');
    }

    public function test_destination_exceeding_max_length_is_rejected(): void
    {
        $response = $this->get(
            $this->resultUrl(['destination' => str_repeat('A', 151)])
        );

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee('Điểm đến quá dài.');
    }

    public function test_text_battery_is_rejected(): void
    {
        $response = $this->get(
            $this->resultUrl(['battery' => 'abc'])
        );

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee('Mức pin phải là số nguyên.');
    }

    public function test_all_empty_fields_are_rejected(): void
    {
        $response = $this->get(
            $this->resultUrl([
                'start' => '',
                'destination' => '',
                'vehicle' => '',
                'battery' => '',
            ])
        );

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee('Vui lòng nhập điểm xuất phát.');
        $response->assertSee('Vui lòng nhập điểm đến.');
        $response->assertSee('Vui lòng chọn loại xe điện.');
        $response->assertSee('Vui lòng nhập mức pin hiện tại.');
    }

    public function test_result_displays_updated_trip_information(): void
    {
        $response = $this->get(
            $this->resultUrl([
                'start' => 'Biên Hòa',
                'destination' => 'Vũng Tàu',
                'vehicle' => 'vf5',
                'battery' => 65,
            ])
        );

        $response->assertStatus(200);
        $response->assertViewIs('trip-planner-result');
        $response->assertSee('id="start" value="Biên Hòa"', false);
        $response->assertSee('id="destination" value="Vũng Tàu"', false);
        $response->assertSee('id="vehicle" value="VinFast VF 5"', false);
        $response->assertSee('id="battery" type="number" value="65"', false);
    }

    public function test_result_no_longer_shows_demo_data(): void
    {
        $response = $this->get($this->resultUrl());

        $response->assertStatus(200);
        $response->assertDontSee('minh họa');
        $response->assertDontSee('310 km');
    }

    public function test_same_location_with_different_case_is_rejected(): void
    {
        $response = $this->get(
            $this->resultUrl([
                'start' => 'Biên Hòa',
                'destination' => 'Biên hòa',
            ])
        );

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee('Điểm đến phải khác điểm xuất phát.');
    }

    public function test_same_location_with_extra_spaces_is_rejected(): void
    {
        $response = $this->get(
            $this->resultUrl([
                'start' => 'Biên Hòa',
                'destination' => 'Biên  Hòa',
            ])
        );

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee('Điểm đến phải khác điểm xuất phát.');
    }

    public function test_start_with_exactly_150_characters_is_not_too_long(): void
    {
        $response = $this->get(
            $this->resultUrl([
                'start' => str_repeat('A', 150),
            ])
        );

        $response->assertStatus(422);
        $response->assertDontSee('quá dài');
        $response->assertSee('Vui lòng chọn một địa chỉ trong danh sách gợi ý.');
    }

    public function test_destination_with_exactly_150_characters_is_not_too_long(): void
    {
        $response = $this->get(
            $this->resultUrl([
                'destination' => str_repeat('B', 150),
            ])
        );

        $response->assertStatus(422);
        $response->assertDontSee('quá dài');
        $response->assertSee('Vui lòng chọn một địa chỉ trong danh sách gợi ý.');
    }
        public function test_all_supported_vehicles_are_accepted(): void
    {
        $vehicles = collect(config('trip_vehicles'))->collapse();

        $this->assertCount(23, $vehicles);

        foreach ($vehicles as $code => $name) {
            $response = $this->get(route('trip-planner.result', [
                'start' => 'TP Hồ Chí Minh',
                'destination' => 'Đà Lạt',
                'vehicle' => $code,
                'battery' => 80,
            ]));

            $response->assertStatus(200);
            $response->assertViewIs('trip-planner-result');
            $response->assertSee('id="vehicle" value="' . $name . '"', false);
        }
    }

    public function test_form_displays_all_vehicle_brands(): void
    {
        $response = $this->get(route('trip-planner'));

        $response->assertStatus(200);

        foreach (config('trip_vehicles') as $brand => $models) {
            $response->assertSee('<optgroup label="' . $brand . '">', false);
        }
    }

    public function test_error_displays_correct_vehicle_name(): void
    {
        $response = $this->get(route('trip-planner.result', [
            'start' => 'TP Hồ Chí Minh',
            'destination' => 'Đà Lạt',
            'vehicle' => 'geely_ex5',
            'battery' => 110,
        ]));

        $response->assertStatus(422);
        $response->assertViewIs('trip-planner-error');
        $response->assertSee('Geely EX5');
    }
    public function test_history_displays_demo_trip(): void
{
    $response = $this->get(route('trip-planner.history'));

    $response->assertOk();
    $response->assertViewHas('isDemo', true);
    $response->assertSee('Dữ liệu chuyến đi minh họa');
    $response->assertSee('TP Hồ Chí Minh');
    $response->assertSee('Đà Lạt');
    $response->assertSee('VinFast VF 8');
    $response->assertSee('310 km');
}

public function test_history_displays_empty_state(): void
{
    $view = $this->view('trip-planner-history', [
        'trips' => [],
        'isDemo' => false,
    ]);

    $view->assertSee('Chưa có chuyến đi nào');
    $view->assertSee('Lập kế hoạch ngay');
    $view->assertDontSee('Dữ liệu chuyến đi minh họa');
}

public function test_history_displays_multiple_trips(): void
{
    $view = $this->view('trip-planner-history', [
        'isDemo' => true,
        'trips' => [
            [
                'origin_name' => 'Biên Hòa',
                'destination_name' => 'Đà Lạt',
                'created_at' => '26/12/2026',
                'feasible' => true,
                'vehicle_name' => 'BYD Atto 3',
                'start_battery_percent' => 80,
            ],
            [
                'origin_name' => 'TP Hồ Chí Minh',
                'destination_name' => 'Vũng Tàu',
                'created_at' => '26/12/2026',
                'feasible' => false,
                'vehicle_name' => 'Tesla Model 3',
                'start_battery_percent' => 5,
                'reason' => 'Mức pin không đủ.',
            ],
        ],
    ]);

    $view->assertSee('Biên Hòa');
    $view->assertSee('Đà Lạt');
    $view->assertSee('Vũng Tàu');
    $view->assertSee('BYD Atto 3');
    $view->assertSee('Tesla Model 3');
    $view->assertSee('Không khả thi');
    $view->assertSee('Mức pin không đủ.');
}


    #[\PHPUnit\Framework\Attributes\DataProvider('sampleTripProvider')]
    public function test_sample_trip_input(
        string $start,
        string $destination,
        string $vehicle,
        string $vehicleName,
        int $battery
    ): void {
        $response = $this->get($this->resultUrl([
            'start' => $start,
            'destination' => $destination,
            'vehicle' => $vehicle,
            'battery' => $battery,
        ]));

        $response->assertOk();
        $response->assertViewIs('trip-planner-result');
        $response->assertSee($start);
        $response->assertSee($destination);
        $response->assertSee($vehicleName);
    }

    public static function sampleTripProvider(): array
    {
        return [
            'TH01 - HCM Da Lat' => [
                'TP Hồ Chí Minh',
                'Đà Lạt',
                'vf8',
                'VinFast VF 8',
                80,
            ],

            'TH02 - HCM Vung Tau' => [
                'TP Hồ Chí Minh',
                'Vũng Tàu',
                'vf3',
                'VinFast VF 3',
                100,
            ],

            'TH03 - HCM Can Tho' => [
                'TP Hồ Chí Minh',
                'Cần Thơ',
                'tesla_model3',
                'Tesla Model 3',
                60,
            ],

            'TH04 - HCM Phan Thiet' => [
                'TP Hồ Chí Minh',
                'Phan Thiết',
                'byd_dolphin',
                'BYD Dolphin',
                75,
            ],

            'TH05 - Ha Noi Hai Phong' => [
                'Hà Nội',
                'Hải Phòng',
                'hyundai_ioniq5',
                'Hyundai IONIQ 5',
                90,
            ],

            'TH06 - Ha Noi Ha Long' => [
                'Hà Nội',
                'Hạ Long',
                'kia_ev6',
                'Kia EV6',
                50,
            ],

            'TH07 - Da Nang Hoi An' => [
                'Đà Nẵng',
                'Hội An',
                'bmw_i4',
                'BMW i4',
                40,
            ],

            'TH08 - Da Nang Hue' => [
                'Đà Nẵng',
                'Huế',
                'mercedes_eqe',
                'Mercedes-Benz EQE',
                20,
            ],

            'TH09 - HCM Nha Trang' => [
                'TP Hồ Chí Minh',
                'Nha Trang',
                'geely_ex5',
                'Geely EX5',
                5,
            ],

            'TH10 - Ha Noi Ninh Binh' => [
                'Hà Nội',
                'Ninh Bình',
                'vf7',
                'VinFast VF 7',
                0,
            ],
        ];
    }
        public function test_result_contains_package_shop_link(): void
    {
        $response = $this->get(route('trip-planner.result', [
            'start' => 'TP Hồ Chí Minh',
            'destination' => 'Đà Lạt',
            'vehicle' => 'vf8',
            'battery' => 80,
        ]));

        $response->assertOk()
            ->assertSee('Xem gói sạc')
            ->assertSee(
                'href="' . route('packages.index') . '?need=',
                false
            );
    }
        public function test_suggests_smallest_active_package(): void
    {
        $this->seed(\Database\Seeders\PackageSeeder::class);

        $this->get($this->resultUrl(['vehicle' => 'vf5', 'battery' => 60]))
            ->assertOk()
            ->assertSeeText('Khởi đầu')
            ->assertSeeText('40 kWh')
            ->assertSeeText('160.000')
            ->assertSeeText('30 ngày');
    }

    public function test_ignores_inactive_charging_package(): void
    {
        $this->seed(\Database\Seeders\PackageSeeder::class);

        \App\Models\Package::where('code', 'START40')
            ->update(['is_active' => false]);

        $this->get($this->resultUrl(['vehicle' => 'vf5', 'battery' => 60]))
            ->assertOk()
            ->assertSeeText('Phổ thông')
            ->assertSeeText('100 kWh')
            ->assertDontSeeText('Khởi đầu');
    }

    public function test_handles_no_suitable_charging_package(): void
    {
        $this->seed(\Database\Seeders\PackageSeeder::class);

        \App\Models\Package::query()
            ->update(['is_active' => false]);

        $this->get($this->resultUrl(['vehicle' => 'vf5', 'battery' => 60]))
            ->assertOk()
            ->assertSeeText('Chưa có gói sạc phù hợp');
    }
}
