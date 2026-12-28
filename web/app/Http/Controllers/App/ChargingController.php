<?php

namespace App\Http\Controllers\App;

use App\Models\ChargingSession;
use App\Models\Station;
use App\Models\Vehicle;
use App\Services\Charging\CoreClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Trạm, cổng sạc và phiên sạc. Phiên đang chạy hỏi Core, lịch sử đọc từ CSDL chung với web. */
class ChargingController
{
    private const STATION_FIELDS = ['code', 'name', 'province', 'region', 'lat', 'lng', 'power_kw', 'total_ports', 'status'];

    public function __construct(private CoreClient $core) {}

    /** Danh sách trạm từ CSDL web, kèm số cổng trống thật từ Core nếu Core đang chạy. */
    public function stations(): JsonResponse
    {
        $online = true;
        $live = collect($this->core->tryCall('GET', '/api/stations', null, $online))->keyBy('code');

        return response()->json([
            'live' => $online,
            'data' => Station::orderBy('code')->get()->map(fn (Station $station) => $station->only(self::STATION_FIELDS) + [
                'free_ports' => $live[$station->code]['free_ports']
                    ?? ($station->status === 'maintenance' ? 0 : $station->available_ports),
            ]),
        ]);
    }

    public function station(string $code): JsonResponse
    {
        $station = Station::where('code', $code)->first();
        abort_if($station === null, 404, "Không tìm thấy trạm $code.");
        $online = true;
        $live = $this->core->tryCall('GET', "/api/stations/$code", null, $online);

        return response()->json([
            'live' => $online,
            'data' => $station->only(self::STATION_FIELDS) + [
                'free_ports' => $station->available_ports,
                'connectors' => $live['connectors'] ?? [],
            ],
        ]);
    }

    public function connector(Request $request, string $code, int $no): JsonResponse
    {
        return response()->json([
            'data' => $this->core->call('GET', "/api/connectors/$code/$no", $request->user()),
            'vehicles' => Vehicle::where('user_id', $request->user()->id)->orderBy('id')->get(['id', 'name', 'battery_kwh']),
        ]);
    }

    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'station_code' => ['required', 'string', 'max:30'],
            'connector' => ['required', 'integer', 'between:1,99'],
            'idempotency_key' => ['required', 'string', 'max:80'],
            'vehicle_id' => ['nullable', 'integer'],
        ]);
        $vehicle = isset($data['vehicle_id'])
            ? Vehicle::where('user_id', $request->user()->id)->findOrFail($data['vehicle_id'])
            : null;
        unset($data['vehicle_id']);

        return response()->json(['data' => $this->core->call('POST', '/api/sessions', $request->user(), $data, $vehicle)], 201);
    }

    public function session(Request $request, int $id): JsonResponse
    {
        return response()->json(['data' => $this->core->call('GET', "/api/sessions/$id", $request->user())]);
    }

    public function stop(Request $request, int $id): JsonResponse
    {
        return response()->json(['data' => $this->core->call('POST', "/api/sessions/$id/stop", $request->user())]);
    }

    public function history(Request $request): JsonResponse
    {
        return response()->json(
            ChargingSession::with('station:id,name,province')->where('user_id', $request->user()->id)
                ->latest('ended_at')->latest('id')->paginate(20)
        );
    }

    public function historyItem(Request $request, int $id): JsonResponse
    {
        return response()->json(['data' => ChargingSession::with('station:id,name,province')
            ->where('user_id', $request->user()->id)->findOrFail($id)]);
    }
}
