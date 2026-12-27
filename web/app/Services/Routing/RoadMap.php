<?php

namespace App\Services\Routing;

use App\Models\Junction;
use App\Models\Road;
use App\Models\Station;

/** Mạng lưới đường đọc từ CSDL (trạm, nút giao, đoạn đường của Nhi). */
class RoadMap
{
    /** Đường thực tế dài hơn đường chim bay khoảng 1,3 lần (quy ước của nhóm). */
    private const DETOUR = 1.3;

    /** Mỗi điểm ngoài mạng lưới được nối vào 3 đỉnh gần nhất (quy ước của nhóm). */
    private const LINKS = 3;

    /** Tốc độ giả định trên đoạn nối, chủ yếu là đường nội thành. */
    private const LINK_SPEED_KMH = 40;

    /** Hai điểm cách nhau không quá số km này (chim bay) thì được nối thẳng. */
    private const DIRECT_KM = 30;

    public Graph $graph;

    /** @var array<string, array{name: string, lat: float, lng: float}> */
    public array $points = [];

    /** @var array<string, Station> trạm còn hoạt động và còn cổng trống */
    public array $stations = [];

    /** @var array<string, Station> trạm đang hoạt động nhưng hết cổng trống; không gồm trạm bảo trì */
    public array $busyStations = [];

    /** @var array<string, array{name: string, lat: float, lng: float}> */
    private array $network = [];

    public function __construct()
    {
        $this->graph = new Graph;

        foreach (Junction::all() as $junction) {
            $this->network[$junction->code] = $junction->only(['name', 'lat', 'lng']);
        }

        foreach (Station::all() as $station) {
            $this->network[$station->code] = $station->only(['name', 'lat', 'lng']);
            if ($station->status === 'available' && $station->available_ports > 0) {
                $this->stations[$station->code] = $station;
            } elseif ($station->status !== 'maintenance') {
                $this->busyStations[$station->code] = $station;
            }
        }

        $this->points = $this->network;

        foreach (Road::all() as $road) {
            $this->graph->addRoad($road->from_code, $road->to_code, $road->distance_km, $road->distance_km / $road->avg_speed_kmh * 60);
        }
    }

    /** Thêm điểm đi hoặc điểm đến. */
    public function addPoint(string $code, string $name, float $lat, float $lng): void
    {
        $distances = array_map(fn (array $node) => self::straightKm($lat, $lng, $node['lat'], $node['lng']), $this->network);
        asort($distances);

        foreach (array_slice($distances, 0, self::LINKS, true) as $node => $km) {
            $km *= self::DETOUR;
            $this->graph->addRoad($code, $node, $km, $km / self::LINK_SPEED_KMH * 60);
        }

        $this->points[$code] = ['name' => $name, 'lat' => $lat, 'lng' => $lng];
    }

    /**
     * Nối thẳng hai điểm gần nhau, để chuyến trong cùng thành phố
     * không phải vòng qua một trạm hay nút giao.
     */
    public function linkIfNear(string $a, string $b): void
    {
        $km = self::straightKm($this->points[$a]['lat'], $this->points[$a]['lng'], $this->points[$b]['lat'], $this->points[$b]['lng']);

        if ($km <= self::DIRECT_KM) {
            $km *= self::DETOUR;
            $this->graph->addRoad($a, $b, $km, $km / self::LINK_SPEED_KMH * 60);
        }
    }

    /** Khoảng cách chim bay từ một vị trí tới đỉnh gần nhất của mạng lưới. */
    public function kmToNetwork(float $lat, float $lng): float
    {
        return min([INF, ...array_map(
            fn (array $node) => self::straightKm($lat, $lng, $node['lat'], $node['lng']),
            array_values($this->network)
        )]);
    }

    /** Khoảng cách đường chim bay (công thức Haversine). */
    public static function straightKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($a)));
    }
}
