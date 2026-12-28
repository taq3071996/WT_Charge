<?php

namespace App\Http\Controllers\App;

use App\Models\Trip;
use App\Services\Routing\RoadMap;
use App\Services\TripPlanner\TripPersistenceService;
use App\Services\TripPlanner\TripPlanningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Lịch trình chuyến đi. Quy tắc kiểm tra theo routes/trips.php của web, thuật toán dùng chung. */
class TripController
{
    private const SESSION_KEY = 'app_trip_planner_result'; // Tách session PWA khỏi web

    public function __construct(private TripPlanningService $planning) {}

    /** Xe chọn được và các thành phố gợi ý sẵn. */
    public function options(Request $request): JsonResponse
    {
        return response()->json([
            'vehicles' => collect($this->planning->vehicles($request->user()))
                ->map(fn (array $vehicle, string $code) => ['code' => $code, 'mine' => $vehicle['vehicle_id'] !== null] + $vehicle)
                ->values(),
            'cities' => collect(config('trip_locations'))->collapse()->keys(),
            'city_points' => collect(config('trip_locations'))->collapse(),
        ]);
    }

    public function plan(Request $request): JsonResponse
    {
        $vehicles = $this->planning->vehicles($request->user());
        $input = $request->only(['start', 'start_lat', 'start_lng', 'destination', 'destination_lat', 'destination_lng', 'vehicle', 'battery']);
        $places = [];

        $validator = Validator::make($input, [
            'start' => ['required', 'string', 'max:150'],
            'destination' => ['required', 'string', 'max:150'],
            'vehicle' => ['required', 'string', Rule::in(array_map('strval', array_keys($vehicles)))],
            'battery' => ['required', 'integer', 'between:0,100'],
        ], [
            'start.required' => 'Vui lòng nhập điểm xuất phát.',
            'destination.required' => 'Vui lòng nhập điểm đến.',
            'max' => 'Địa chỉ quá dài.',
            'vehicle.*' => 'Vui lòng chọn xe.',
            'battery.*' => 'Mức pin phải là số nguyên từ 0 đến 100.',
        ]);

        $validator->after(function ($validator) use ($input, &$places) {
            if ($validator->errors()->hasAny(['start', 'destination'])) {
                return;
            }

            foreach (['start', 'destination'] as $field) {
                $place = $this->planning->location($input[$field], $input["{$field}_lat"] ?? null, $input["{$field}_lng"] ?? null);

                if ($place === null) {
                    $validator->errors()->add($field, 'Vui lòng chọn một địa chỉ trong danh sách gợi ý.');
                } elseif (! $this->planning->covers($place)) {
                    $validator->errors()->add($field, 'Địa điểm này nằm ngoài vùng hỗ trợ (chỉ gồm đất liền Việt Nam).');
                } else {
                    $places[$field] = $place;
                }
            }

            if (count($places) === 2 && $this->planning->samePlace($places['start'], $places['destination'])) {
                $validator->errors()->add('destination', 'Điểm đến phải khác điểm xuất phát.');
            }
        });
        $validator->validate();

        $result = $this->planning->plan($places['start'], $places['destination'], $vehicles[$input['vehicle']], (float) $input['battery']);

        // Giữ kết quả trong phiên để lúc lưu không phải tin số liệu trình duyệt gửi lên.
        $resultToken = null;

        if ($request->user()) {
            $resultToken = (string) \Illuminate\Support\Str::uuid();
            $request->session()->put(self::SESSION_KEY, [
                'result_token' => $resultToken,
                'is_demo' => false,
                'user_id' => $request->user()->id,
                'data' => $result['data'],
                'stops' => $result['stops'],
            ]);
        }

        return response()->json([
            'trip' => $result['data'] + ['vehicle_name' => $vehicles[$input['vehicle']]['name']],
            'stops' => $result['stops'],
            'route' => $result['route'],
            'package' => $result['package']?->only(['id', 'name', 'kwh', 'price']),
            'rough_places' => $result['roughPlaces'],
            'result_token' => $resultToken,
            'can_save' => $request->user() !== null,
        ]);
    }

        public function store(Request $request, TripPersistenceService $trips): JsonResponse
        {
        $result = $request->session()->get(self::SESSION_KEY);
        abort_unless(
            is_array($result) &&
            ($result['is_demo'] ?? true) === false &&
            ($result['user_id'] ?? null) === $request->user()->id &&
            is_array($result['data'] ?? null) &&
            is_string($request->input('result_token')) &&
            is_string($result['result_token'] ?? null) &&
            $request->input('result_token') === $result['result_token'],
            409,
            'Chưa có kết quả chuyến đi hợp lệ để lưu. Hãy tính lại lịch trình.'
        );

        $trip = $trips->save($request->user(), $result['data'], $result['stops'] ?? []);
        $request->session()->forget(self::SESSION_KEY);

        return response()->json(['id' => $trip->id], 201);
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => Trip::where('user_id', $request->user()->id)
            ->with('vehicle:id,name')->withCount('stops')->latest()->latest('id')->limit(50)->get()]);
    }

    public function show(Request $request, Trip $trip): JsonResponse
    {
        abort_unless($trip->user_id === $request->user()->id, 404);
        $trip->load(['vehicle:id,name', 'suggestedPackage:id,name,kwh,price', 'stops.station']);

        $network = (new RoadMap)->points;
        $route = collect($trip->route_codes)->filter(fn (string $code) => isset($network[$code]))
            ->map(fn (string $code) => ['code' => $code] + $network[$code])->values()->all();

        return response()->json([
            'trip' => ['vehicle_name' => $trip->vehicle_name ?? $trip->vehicle?->name] + $trip->makeHidden(['vehicle', 'suggestedPackage', 'stops'])->toArray(),
            'stops' => $trip->stops->map(fn ($stop) => $stop->makeHidden('station')->toArray()
                + $stop->station->only(['code', 'name', 'province', 'power_kw'])),
            'route' => $trip->feasible ? [
                ['code' => 'START', 'name' => $trip->origin_name, 'lat' => $trip->origin_lat, 'lng' => $trip->origin_lng],
                ...$route,
                ['code' => 'END', 'name' => $trip->destination_name, 'lat' => $trip->destination_lat, 'lng' => $trip->destination_lng],
            ] : [],
            'package' => $trip->suggestedPackage?->only(['id', 'name', 'kwh', 'price']),
            'rough_places' => [],
            'can_save' => false,
        ]);
    }
}
