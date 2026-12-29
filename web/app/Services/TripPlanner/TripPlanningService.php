<?php

namespace App\Services\TripPlanner;

use App\Models\Package;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Routing\RoadMap;
use App\Services\Routing\TripPlanner;
use Illuminate\Support\Str;

/** Cầu nối giữa form lịch trình và thuật toán trong App\Services\Routing. */
class TripPlanningService
{
    /** Xa mạng lưới đường hơn mức này thì không ước tính được. */
    private const MAX_KM_TO_NETWORK = 150;

    /** Xa hơn mức này thì vẫn tính nhưng báo cho người dùng là ước tính thô. */
    private const ROUGH_KM_TO_NETWORK = 30;

    /** Các đảo không có đường bộ tới đất liền: [vĩ độ từ, đến, kinh độ từ, đến]. */
    private const ISLANDS = [
        [9.7, 10.5, 103.7, 104.15],  // Phú Quốc
        [8.5, 8.85, 106.4, 106.8],   // Côn Đảo
        [10.4, 10.65, 108.8, 109.1], // Phú Quý
        [15.3, 15.5, 109.0, 109.2],  // Lý Sơn
    ];

    public function __construct(private TripPlanner $planner) {}

    /**
     * Các xe người dùng chọn được: xe đã lưu ("mine-{id}") và các mẫu xe có sẵn.
     *
     * @return array<string, array{name: string, vehicle_id: ?int, battery_kwh: float, consumption: float}>
     */
    public function vehicles(?User $user): array
    {
        $vehicles = [];

        foreach ($user ? Vehicle::where('user_id', $user->id)->orderBy('id')->get() : [] as $vehicle) {
            $vehicles["mine-$vehicle->id"] = [
                'name' => $vehicle->name,
                'vehicle_id' => $vehicle->id,
                'battery_kwh' => $vehicle->battery_kwh,
                'consumption' => $vehicle->consumption_kwh_per_100km,
            ];
        }

        foreach (collect(config('trip_vehicles'))->collapse() as $code => $name) {
            [$battery, $consumption] = config("trip_vehicle_specs.$code");
            $vehicles[$code] = ['name' => $name, 'vehicle_id' => null, 'battery_kwh' => $battery, 'consumption' => $consumption];
        }

        return $vehicles;
    }

    /**
     * Xác định vị trí của điểm đi/đến. Có tọa độ (chọn từ gợi ý hoặc vị trí hiện tại) thì dùng tọa độ;
     * không có thì tìm theo tên thành phố, không phân biệt hoa thường, dấu, khoảng trắng và chữ "TP".
     *
     * @return array{name: string, lat: float, lng: float}|null
     */
    public function location(string $name, mixed $lat = null, mixed $lng = null): ?array
    {
        if (is_numeric($lat) && is_numeric($lng)) {
            return ['name' => trim($name), 'lat' => (float) $lat, 'lng' => (float) $lng];
        }

        foreach (collect(config('trip_locations'))->collapse() as $known => [$lat, $lng]) {
            if ($this->normalize($known) === $this->normalize($name)) {
                return ['name' => $known, 'lat' => $lat, 'lng' => $lng];
            }
        }

        return null;
    }

    /** Vị trí có nằm trong vùng mà dữ liệu đường của dự án phục vụ được không. */
    public function covers(array $place): bool
    {
        ['lat' => $lat, 'lng' => $lng] = $place;

        if ($lat < 8 || $lat > 23.5 || $lng < 102 || $lng > 110) {
            return false;
        }

        foreach (self::ISLANDS as [$south, $north, $west, $east]) {
            if ($lat >= $south && $lat <= $north && $lng >= $west && $lng <= $east) {
                return false;
            }
        }

        return (new RoadMap)->kmToNetwork($lat, $lng) <= self::MAX_KM_TO_NETWORK;
    }

    /** Hai vị trí cách nhau dưới 300 m thì coi là một. */
    public function samePlace(array $a, array $b): bool
    {
        return RoadMap::straightKm($a['lat'], $a['lng'], $b['lat'], $b['lng']) < 0.3;
    }

    /**
     * @param  array{name: string, lat: float, lng: float}  $origin
     * @param  array{name: string, lat: float, lng: float}  $destination
     * @param  array{name: string, vehicle_id: ?int, battery_kwh: float, consumption: float}  $vehicle
     * @return array{data: array, stops: list<array>, route: list<array>, package: ?Package, roughPlaces: list<string>}
     *               data và stops có đúng dạng TripPersistenceService cần để lưu.
     */
    public function plan(array $origin, array $destination, array $vehicle, float $startPercent): array
    {
        $map = new RoadMap;
        $map->addPoint('START', ...$origin);
        $map->addPoint('END', ...$destination);
        $map->linkIfNear('START', 'END');

        $calculate = fn (array $stations) => $this->planner->plan(
            $map->graph,
            array_map(fn ($station) => $station->power_kw, $stations),
            'START',
            'END',
            $vehicle['battery_kwh'],
            $vehicle['consumption'],
            $startPercent,
        );

        // Ưu tiên trạm còn cổng trống. Chỉ khi không đi được mới tính cả trạm đang bận,
        // vì lúc xe tới nơi trạm có thể đã trống (trang kết quả có cảnh báo).
        $stations = $map->stations;
        $trip = $calculate($stations);

        if (! $trip['feasible']) {
            $stations += $map->busyStations;
            $trip = $calculate($stations);
        }

        $stops = array_map(function (array $stop) use ($map, $stations) {
            $station = $stations[$stop['code']];

            return $stop + [
                'station_id' => $station->id,
                'name' => $station->name,
                'province' => $station->province,
                'power_kw' => $station->power_kw,
                'busy' => isset($map->busyStations[$stop['code']]),
            ];
        }, $trip['stops']);

        $package = $trip['total_charge_kwh'] > 0 ? Package::smallestFor($trip['total_charge_kwh']) : null;
        $route = $trip['route_codes'] ?? [];
        unset($trip['stops']);

        // Điểm đi và điểm đến đã có cột tọa độ riêng, nên chỉ lưu các đỉnh của mạng lưới.
        if ($trip['feasible']) {
            $trip['route_codes'] = array_slice($route, 1, -1);
        }

        return [
            'data' => $trip + [
                'vehicle_id' => $vehicle['vehicle_id'],
                'vehicle_name' => $vehicle['name'],
                'suggested_package_id' => $package?->id,
                'origin_name' => $origin['name'],
                'origin_lat' => $origin['lat'],
                'origin_lng' => $origin['lng'],
                'destination_name' => $destination['name'],
                'destination_lat' => $destination['lat'],
                'destination_lng' => $destination['lng'],
                'battery_kwh' => $vehicle['battery_kwh'],
                'consumption_kwh_per_100km' => $vehicle['consumption'],
                'start_battery_percent' => $startPercent,
            ],
            'stops' => $stops,
            'route' => array_map(fn (string $code) => ['code' => $code] + $map->points[$code], $route),
            'package' => $package,
            'roughPlaces' => array_column(array_filter(
                [$origin, $destination],
                fn (array $place) => $map->kmToNetwork($place['lat'], $place['lng']) > self::ROUGH_KM_TO_NETWORK
            ), 'name'),
        ];
    }

    private function normalize(string $name): string
    {
        $name = preg_replace('/\s+/', ' ', trim(Str::lower(Str::ascii($name))));

        return preg_replace('/^(tp\.? ?|thanh pho )/', '', $name);
    }
}
