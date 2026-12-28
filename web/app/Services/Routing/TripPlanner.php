<?php

namespace App\Services\Routing;

/**
 * Lập lịch trình có điểm dừng sạc.
 *
 * 1. Tính quãng đường đi được từ pin, luôn giữ lại 15%.
 * 2. Tạo đồ thị mới, chỉ nối hai điểm khi xe đủ pin đi thẳng tới (theo đường ngắn nhất).
 * 3. Chạy Dijkstra trên đồ thị mới để tổng thời gian lái và sạc nhỏ nhất.
 *
 * Mỗi lần dừng đều sạc đến 80%, nên pin lúc rời một trạm luôn biết trước.
 */
class TripPlanner
{
    public const RESERVE_PERCENT = 15.0;

    public const CHARGE_TO_PERCENT = 80.0;

    /** Sai số cho phép khi so sánh số thực. */
    private const EPSILON = 1e-9;

    public function __construct(private Dijkstra $dijkstra) {}

    /**
     * @param  array<string, float>  $stations  mã trạm dùng được => công suất (kW)
     * @return array{feasible: bool, reason: ?string, total_distance_km: ?float, driving_minutes: ?int,
     *     charging_minutes: ?int, total_charge_kwh: ?float, arrival_battery_percent: ?float,
     *     route_codes: ?list<string>, stops: list<array<string, mixed>>}
     */
    public function plan(
        Graph $roads,
        array $stations,
        string $from,
        string $to,
        float $batteryKwh,
        float $consumptionPer100Km,
        float $startPercent,
    ): array {
        $percentPerKm = $consumptionPer100Km / $batteryKwh; // (kWh/100 km ÷ 100) ÷ kWh × 100%
        $rangeKm = fn (float $percent) => max(0, $percent - self::RESERVE_PERCENT) / $percentPerKm;

        if ($startPercent <= self::RESERVE_PERCENT) {
            return $this->infeasible('Pin hiện tại không cao hơn mức dự phòng 15%. Hãy sạc trước khi đi.');
        }

        $legs = [$from => $this->dijkstra->run($roads, $from)];
        if (! $legs[$from]->reaches($to)) {
            return $this->infeasible('Không tìm thấy đường đi giữa hai điểm trong dữ liệu bản đồ.');
        }

        unset($stations[$from], $stations[$to]);
        $plan = new Graph;

        foreach ([$from, ...array_map('strval', array_keys($stations))] as $a) {
            $legs[$a] ??= $this->dijkstra->run($roads, $a);
            $departure = $a === $from ? $startPercent : self::CHARGE_TO_PERCENT;

            foreach ([$to, ...array_map('strval', array_keys($stations))] as $b) {
                if ($a === $b || ! $legs[$a]->reaches($b)) {
                    continue;
                }

                $arrival = $departure - $legs[$a]->km($b) * $percentPerKm;
                if ($arrival < self::RESERVE_PERCENT - self::EPSILON) {
                    continue; // không đủ pin
                }

                $chargeMinutes = 0.0;
                if ($b !== $to) {
                    if ($arrival >= self::CHARGE_TO_PERCENT) {
                        continue; // còn trên 80% thì chưa cần dừng
                    }
                    $chargeMinutes = $this->chargeKwh($arrival, $batteryKwh) / $stations[$b] * 60;
                }

                $plan->addEdge($a, $b, $legs[$a]->km($b), $legs[$a]->minutes($b) + $chargeMinutes);
            }
        }

        $best = $this->dijkstra->run($plan, $from, 'minutes');

        if (! $best->reaches($to)) {
            return $this->infeasible($plan->edgesFrom($from) === []
                ? sprintf('Với %s%% pin, xe đi được khoảng %d km nhưng không có trạm khả dụng nào trong tầm này. Hãy sạc trước khi đi.', round($startPercent, 1), $rangeKm($startPercent))
                : sprintf('Có đoạn không có trạm khả dụng đủ gần: sạc đến 80%% xe chỉ đi được khoảng %d km.', $rangeKm(self::CHARGE_TO_PERCENT)));
        }

        return $this->describe($best->pathTo($to), $legs, $stations, $batteryKwh, $percentPerKm, $startPercent);
    }

    /**
     * @param  list<string>  $points  điểm đi, các trạm dừng, điểm đến
     * @param  array<string, ShortestPaths>  $legs
     * @param  array<string, float>  $stations
     */
    private function describe(array $points, array $legs, array $stations, float $batteryKwh, float $percentPerKm, float $percent): array
    {
        $km = $driving = $charging = $charged = 0.0;
        $route = [$points[0]];
        $stops = [];
        $last = count($points) - 1;

        for ($i = 1; $i <= $last; $i++) {
            $leg = $legs[$points[$i - 1]];
            $code = $points[$i];

            $km += $leg->km($code);
            $driving += $leg->minutes($code);
            $percent -= $leg->km($code) * $percentPerKm;
            array_push($route, ...array_slice($leg->pathTo($code), 1));

            if ($i === $last) {
                break;
            }

            $kwh = $this->chargeKwh($percent, $batteryKwh);
            $minutes = $kwh / $stations[$code] * 60;
            $stops[] = [
                'code' => $code,
                'distance_from_start_km' => round($km, 2),
                'arrival_battery_percent' => round($percent, 2),
                'departure_battery_percent' => self::CHARGE_TO_PERCENT,
                'charge_kwh' => round($kwh, 3),
                'charge_minutes' => (int) round($minutes),
            ];
            $charged += $kwh;
            $charging += $minutes;
            $percent = self::CHARGE_TO_PERCENT;
        }

        return [
            'feasible' => true,
            'reason' => null,
            'total_distance_km' => round($km, 2),
            'driving_minutes' => (int) round($driving),
            'charging_minutes' => (int) round($charging),
            'total_charge_kwh' => round($charged, 3),
            'arrival_battery_percent' => round($percent, 2),
            'route_codes' => $route,
            'stops' => $stops,
        ];
    }

    private function chargeKwh(float $arrivalPercent, float $batteryKwh): float
    {
        return (self::CHARGE_TO_PERCENT - $arrivalPercent) / 100 * $batteryKwh;
    }

    private function infeasible(string $reason): array
    {
        return [
            'feasible' => false,
            'reason' => $reason,
            'total_distance_km' => null,
            'driving_minutes' => null,
            'charging_minutes' => null,
            'total_charge_kwh' => null,
            'arrival_battery_percent' => null,
            'route_codes' => null,
            'stops' => [],
        ];
    }
}
