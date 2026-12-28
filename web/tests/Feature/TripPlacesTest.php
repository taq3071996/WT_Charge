<?php

namespace Tests\Feature;

use Database\Seeders\MapDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Nhập địa chỉ tự do và vị trí hiện tại trên form lịch trình. */
class TripPlacesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MapDataSeeder::class);
        Http::preventStrayRequests(); // test không gọi dịch vụ thật
    }

    private function feature(array $properties, array $position = [106.6980, 10.7725]): array
    {
        return ['properties' => $properties + ['countrycode' => 'VN'], 'geometry' => ['coordinates' => $position]];
    }

    private function search(string $query)
    {
        return $this->getJson(route('trip-planner.places', ['q' => $query]));
    }

    private function trip(array $overrides = [])
    {
        return $this->get(route('trip-planner.result', $overrides + [
            'start' => 'Vị trí hiện tại', 'start_lat' => '10.772530', 'start_lng' => '106.698036',
            'destination' => 'Hồ Xuân Hương, Đà Lạt', 'destination_lat' => '11.945080', 'destination_lng' => '108.448722',
            'vehicle' => 'vf9', 'battery' => 60,
        ]));
    }

    public function test_suggests_vietnamese_addresses(): void
    {
        Http::fake(['*' => Http::response(['features' => [
            $this->feature(['name' => 'Chợ Bến Thành', 'street' => 'Lê Lợi', 'district' => 'Bến Thành', 'city' => 'Thành phố Hồ Chí Minh']),
            $this->feature(['housenumber' => '10', 'street' => 'Lê Lợi', 'city' => 'Huế']),
            $this->feature(['name' => 'Phnom Penh', 'countrycode' => 'KH']),
            $this->feature([]),
        ]])]);

        $this->search('chợ bến thành')->assertOk()->assertExactJson([
            ['name' => 'Chợ Bến Thành', 'detail' => 'Lê Lợi, Bến Thành, Thành phố Hồ Chí Minh', 'lat' => 10.7725, 'lng' => 106.698],
            ['name' => '10 Lê Lợi', 'detail' => 'Huế', 'lat' => 10.7725, 'lng' => 106.698],
        ]);

        // Hỏi lại câu cũ thì lấy kết quả đã lưu, không gọi dịch vụ lần nữa.
        $this->search('  Chợ  Bến Thành ')->assertOk()->assertJsonCount(2);
        Http::assertSentCount(1);
    }

    public function test_short_queries_are_not_sent(): void
    {
        Http::fake();
        $this->search('Đà')->assertOk()->assertExactJson([]);
        $this->getJson(route('trip-planner.places').'?q[]=x')->assertOk()->assertExactJson([]);
        Http::assertNothingSent();
    }

    public function test_service_failure_is_reported_and_not_cached(): void
    {
        Http::fakeSequence()->push('busy', 503)->push(['features' => [$this->feature(['name' => 'Chợ'])]]);
        $this->search('chợ bến')->assertStatus(503);
        $this->search('chợ bến')->assertOk()->assertJsonCount(1);

        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $this->search('chợ khác')->assertStatus(503);
    }

    public function test_plans_from_current_location_to_an_address(): void
    {
        $response = $this->trip()->assertOk()
            ->assertSee('value="Vị trí hiện tại"', false)
            ->assertSee('value="Hồ Xuân Hương, Đà Lạt"', false)
            ->assertDontSee('Ước tính thô');

        $this->assertTrue($response['trip']['feasible']);
        $this->assertSame(10.77253, $response['trip']['origin_lat']);
        $this->assertEqualsWithDelta(350, $response['trip']['total_distance_km'], 15);
    }

    public function test_nearby_places_are_connected_directly(): void
    {
        $response = $this->trip(['destination' => 'Sân bay Tân Sơn Nhất', 'destination_lat' => 10.81065, 'destination_lng' => 106.66478])->assertOk();

        // Chim bay khoảng 5,6 km, nhân 1,3 còn dưới 8 km.
        $this->assertLessThan(8, $response['trip']['total_distance_km']);
        $this->assertCount(2, $response['route']);
    }

    public function test_places_outside_the_road_network_are_rejected(): void
    {
        foreach ([[10.2899, 103.9840], [8.6830, 106.6070], [13.7563, 100.5018], [0, 0], ['1e999', 106]] as [$lat, $lng]) {
            $this->trip(['destination_lat' => $lat, 'destination_lng' => $lng])
                ->assertStatus(422)->assertSee('nằm ngoài vùng hỗ trợ');
        }
    }

    public function test_far_but_supported_places_show_a_warning(): void
    {
        $this->trip(['destination' => 'Buôn Ma Thuột', 'destination_lat' => 12.6797, 'destination_lng' => 108.0447])
            ->assertOk()->assertSee('Ước tính thô');
    }

    public function test_address_without_a_position_must_be_chosen_from_suggestions(): void
    {
        foreach ([[null, null], ['abc', '106'], ['10.7', null]] as [$lat, $lng]) {
            $this->trip(['start' => '12 Đường Lạ', 'start_lat' => $lat, 'start_lng' => $lng])
                ->assertStatus(422)->assertSee('Vui lòng chọn một địa chỉ trong danh sách gợi ý.');
        }
    }

    public function test_same_position_with_different_names_is_rejected(): void
    {
        $this->trip(['destination' => 'Chợ Bến Thành', 'destination_lat' => 10.7726, 'destination_lng' => 106.6981])
            ->assertStatus(422)->assertSee('Điểm đến phải khác điểm xuất phát.');
    }

    public function test_form_keeps_the_chosen_position_when_recalculating(): void
    {
        $this->get(route('trip-planner', ['start' => 'Vị trí hiện tại', 'start_lat' => '10.77', 'start_lng' => '106.69']))
            ->assertOk()
            ->assertSee('name="start_lat" value="10.77"', false)
            ->assertSee('Dùng vị trí hiện tại');
    }
}
