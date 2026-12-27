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
     * Tìm địa điểm theo tên, không phân biệt hoa thường, dấu, khoảng trắng và chữ "TP".
     *
     * @return array{name: string, lat: float, lng: float}|null
     */
    public function location(string $name): ?array
    {
        foreach (collect(config('trip_locations'))->collapse() as $known => [$lat, $lng]) {
            if ($this->normalize($known) === $this->normalize($name)) {
                return ['name' => $known, 'lat' => $lat, 'lng' => $lng];
            }
        }

        return null;
    }

    /**
     * @param  array{name: string, lat: float, lng: float}  $origin
     * @param  array{name: string, lat: float, lng: float}  $destination
     * @param  array{name: string, vehicle_id: ?int, battery_kwh: float, consumption: float}  $vehicle
     * @return array{data: array, stops: list<array>, route: list<array>, package: ?Package}
     *               data và stops có đúng dạng TripPersistenceService cần để lưu.
     */
    public function plan(array $origin, array $destination, array $vehicle, float $startPercent): array
    {
        $map = new RoadMap;
        $map->addPoint('START', ...$origin);
        $map->addPoint('END', ...$destination);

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
        ];
    }

    private function normalize(string $name): string
    {
        $name = preg_replace('/\s+/', ' ', trim(Str::lower(Str::ascii($name))));

        return preg_replace('/^(tp\.? ?|thanh pho )/', '', $name);
    }
}
