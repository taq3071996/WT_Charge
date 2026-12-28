<?php

use App\Services\TripPlanner\PlaceSearch;
use App\Services\TripPlanner\TripPlanningService;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

Route::get('/trip-planner', function (Request $request, TripPlanningService $planning) {
    return view('trip-planner', [
        'myVehicles' => array_filter(
            $planning->vehicles($request->user()),
            fn ($vehicle) => $vehicle['vehicle_id'] !== null
        ),
    ]);
})->name('trip-planner');

// Gợi ý địa chỉ khi gõ. Giới hạn số lần gọi vì phía sau là dịch vụ miễn phí dùng chung.
Route::get('/trip-planner/places', function (Request $request, PlaceSearch $search) {
    $query = $request->query('q');

    if (! is_string($query) || mb_strlen(trim($query)) < 3 || mb_strlen($query) > 150) {
        return response()->json([]);
    }

    $places = $search->search($query);

    return $places === null
        ? response()->json(['message' => 'Dịch vụ tìm địa chỉ đang bận.'], 503)
        : response()->json($places);
})->middleware('throttle:60,1')->name('trip-planner.places');

Route::get('/trip-planner/result', function (Request $request, TripPlanningService $planning) {

    $vehicles = $planning->vehicles($request->user());

    $input = $request->only([
        'start',
        'start_lat',
        'start_lng',
        'destination',
        'destination_lat',
        'destination_lng',
        'vehicle',
        'battery'
    ]);

    $locate = fn (string $field) => $planning->location(
        $input[$field],
        $input["{$field}_lat"] ?? null,
        $input["{$field}_lng"] ?? null
    );

    $validator = Validator::make($input, [
        'start' => 'required|string|max:150',
        'destination' => 'required|string|max:150|different:start',
        'vehicle' => [
            'required',
            'string',
            \Illuminate\Validation\Rule::in(
                array_map('strval', array_keys($vehicles))
            ),
        ],
        'battery' => 'required|integer|min:0|max:100',
    ], [
        'start.required' => 'Vui lòng nhập điểm xuất phát.',
        'start.string' => 'Điểm xuất phát không hợp lệ.',
        'start.max' => 'Điểm xuất phát quá dài.',

        'destination.required' => 'Vui lòng nhập điểm đến.',
        'destination.string' => 'Điểm đến không hợp lệ.',
        'destination.max' => 'Điểm đến quá dài.',
        'destination.different' => 'Điểm đến phải khác điểm xuất phát.',

        'vehicle.required' => 'Vui lòng chọn loại xe điện.',
        'vehicle.in' => 'Loại xe điện không hợp lệ.',

        'battery.required' => 'Vui lòng nhập mức pin hiện tại.',
        'battery.integer' => 'Mức pin phải là số nguyên.',
        'battery.min' => 'Mức pin không được nhỏ hơn 0%.',
        'battery.max' => 'Mức pin không được vượt quá 100%.',
    ]);

    $validator->after(function ($validator) use ($input, $planning, $locate) {
        if ($validator->errors()->has('start') ||
            $validator->errors()->has('destination')) {
            return;
        }

        $normalize = function ($value) {
            return mb_strtolower(
                preg_replace('/\s+/u', ' ', trim($value)),
                'UTF-8'
            );
        };

        if ($normalize($input['start']) ===
            $normalize($input['destination'])) {
            $validator->errors()->add(
                'destination',
                'Điểm đến phải khác điểm xuất phát.'
            );
            return;
        }

        $origin = $locate('start');
        $destination = $locate('destination');

        foreach (['start' => $origin, 'destination' => $destination] as $field => $place) {
            if ($place === null) {
                $validator->errors()->add(
                    $field,
                    'Vui lòng chọn một địa chỉ trong danh sách gợi ý.'
                );
            } elseif (! $planning->covers($place)) {
                $validator->errors()->add(
                    $field,
                    'Địa điểm này nằm ngoài vùng hỗ trợ (chỉ gồm đất liền Việt Nam).'
                );
            }
        }

        if ($origin && $destination && $planning->samePlace($origin, $destination)) {
            $validator->errors()->add(
                'destination',
                'Điểm đến phải khác điểm xuất phát.'
            );
        }
    });

    if ($validator->fails()) {

        $fieldErrors = [];

        foreach ($validator->errors()->messages() as $field => $messages) {
            $fieldErrors[$field] = $messages[0];
        }

        return response()->view('trip-planner-error', [
            'input' => $input,
            'fieldErrors' => $fieldErrors,
            'vehicles' => array_map(fn ($vehicle) => $vehicle['name'], $vehicles),
        ], 422);
    }

    $vehicle = $vehicles[$input['vehicle']];

    $result = $planning->plan(
        $locate('start'),
        $locate('destination'),
        $vehicle,
        (float) $input['battery']
    );

    // Giữ kết quả trong phiên để nút "Lưu chuyến đi" dùng.
    $resultToken = null;

    if ($request->user()) {
        $resultToken = (string) \Illuminate\Support\Str::uuid();

        $request->session()->put('trip_planner_result', [
            'result_token' => $resultToken,
            'is_demo' => false,
            'user_id' => $request->user()->id,
            'data' => $result['data'],
            'stops' => $result['stops'],
        ]);
    }

    return view('trip-planner-result', [
        'resultToken' => $resultToken,
        'input' => $input,
        'vehicle' => $vehicle,
        'trip' => $result['data'],
        'stops' => $result['stops'],
        'route' => $result['route'],
        'suggestedPackage' => $result['package'],
        'roughPlaces' => $result['roughPlaces'],
    ]);

})->name('trip-planner.result');

Route::get('/trip-planner/history', function (Request $request) {

    if ($request->user()) {
        $trips = \App\Models\Trip::query()
            ->where('user_id', $request->user()->id)
            ->with(['vehicle', 'suggestedPackage'])
            ->withCount('stops')
            ->latest()
            ->orderByDesc('id')
            ->get()
            ->map(function ($trip) {
                return [
                    'id' => $trip->id,
                    'origin_name' => $trip->origin_name,
                    'destination_name' => $trip->destination_name,
                    'created_at' => $trip->created_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y'),
                    'feasible' => $trip->feasible,
                    'reason' => $trip->reason,
                    'total_distance_km' => $trip->total_distance_km,
                    'duration_hours' =>
                        $trip->driving_minutes !== null &&
                        $trip->charging_minutes !== null
                            ? ($trip->driving_minutes + $trip->charging_minutes) / 60
                            : null,
                    'energy_kwh' => $trip->total_charge_kwh,
                    'stops_count' => $trip->stops_count,
                    'vehicle_name' => $trip->vehicle_name ?? $trip->vehicle?->name,
                    'start_battery_percent' => $trip->start_battery_percent,
                    'suggested_package' => $trip->suggestedPackage?->name,
                ];
            });

        return view('trip-planner-history', [
            'trips' => $trips,
            'isDemo' => false,
        ]);
    }

    $trips = [
        [
            'origin_name' => 'TP Hồ Chí Minh',
            'destination_name' => 'Đà Lạt',
            'created_at' => '25/12/2026',
            'feasible' => true,
            'total_distance_km' => 310,
            'duration_hours' => 6.5,
            'energy_kwh' => 25,
            'stops_count' => 2,
            'vehicle_code' => 'vf8',
            'vehicle_name' => 'VinFast VF 8',
            'start_battery_percent' => 80,
            'suggested_package' => \App\Models\Package::smallestFor(25.0)?->name,
        ],
    ];

    return view('trip-planner-history', [
        'trips' => $trips,
        'isDemo' => true,
    ]);

})->name('trip-planner.history');

Route::get('/trip-planner/history/{trip}', function (
    Request $request,
    \App\Models\Trip $trip
) {
    abort_unless(
        $trip->user_id == $request->user()->id,
        404
    );

    $trip->load([
        'vehicle',
        'suggestedPackage',
        'stops',
    ]);

    return view('trip-planner-detail', [
        'trip' => $trip,
    ]);

})->middleware('auth')->name('trip-planner.detail');

Route::post('/trip-planner/save', function (Request $request) {

    $result = $request->session()->get('trip_planner_result');

    if (
        !is_array($result) ||
        ($result['is_demo'] ?? true) !== false ||
        ($result['user_id'] ?? null) !== $request->user()->id ||
        !is_array($result['data'] ?? null) ||
        !is_string($request->input('result_token')) ||
        !is_string($result['result_token'] ?? null) ||
        $request->input('result_token') !== $result['result_token']
    ) {
        return redirect()
            ->route('trip-planner')
            ->with('error', 'Chưa có kết quả chuyến đi hợp lệ để lưu.');
    }

    $trip = app(
        \App\Services\TripPlanner\TripPersistenceService::class
    )->save(
        $request->user(),
        $result['data'],
        $result['stops'] ?? []
    );

    $request->session()->forget('trip_planner_result');

    return redirect()
        ->route('trip-planner.detail', ['trip' => $trip->id])
        ->with('ok', 'Đã lưu chuyến đi thành công.');

})->middleware('auth')->name('trip-planner.save');
