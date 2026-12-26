
<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

Route::get('/trip-planner', function () {
    return view('trip-planner');
})->name('trip-planner');

Route::get('/trip-planner/result', function (Request $request) {

    $input = $request->only([
        'start',
        'destination',
        'vehicle',
        'battery'
    ]);

    $validator = Validator::make($input, [
        'start' => 'required|string|max:150',
        'destination' => 'required|string|max:150|different:start',
        'vehicle' => [
        'required',
        'string',
        \Illuminate\Validation\Rule::in(
            collect(config('trip_vehicles'))->collapse()->keys()->all()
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
    $validator->after(function ($validator) use ($input) {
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
        ], 422);
    }

    return view('trip-planner-result');

})->name('trip-planner.result');

Route::get('/trip-planner/history', function () {

    $trips = [
        [
            'origin_name' => 'TP Hồ Chí Minh',
            'destination_name' => 'Đà Lạt',
            'created_at' => '25/12/2026',
            'feasible' => true,
            'total_distance_km' => 310,
            'duration_hours' => 6.5,
            'energy_kwh' => 65,
            'stops_count' => 2,
            'vehicle_code' => 'vf8',
            'vehicle_name' => 'VinFast VF 8',
            'start_battery_percent' => 80,
            'suggested_package' => '30 kWh',
        ],
    ];

    return view('trip-planner-history', [
        'trips' => $trips,
        'isDemo' => true,
    ]);

})->name('trip-planner.history');
