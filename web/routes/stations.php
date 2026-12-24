<?php

use Illuminate\Support\Facades\Route;

$loadStations = static function (): array {
    $path = database_path('data/stations.csv');
    $handle = fopen($path, 'r');

    if ($handle === false) {
        abort(500, 'Unable to read the station dataset.');
    }

    try {
        $headers = fgetcsv($handle);

        if (! is_array($headers)) {
            abort(500, 'The station dataset is empty or invalid.');
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        $requiredHeaders = [
            'code',
            'name',
            'province',
            'region',
            'lat',
            'lng',
            'power_kw',
            'total_ports',
            'available_ports',
            'status',
        ];

        if (array_diff($requiredHeaders, $headers) !== []) {
            abort(500, 'The station dataset has an invalid header.');
        }

        $stations = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($headers)) {
                continue;
            }

            $station = array_combine($headers, $row);

            if ($station === false) {
                continue;
            }

            foreach (['code', 'name', 'province', 'region', 'status'] as $field) {
                $station[$field] = trim((string) ($station[$field] ?? ''));
            }

            foreach (['lat', 'lng', 'power_kw', 'total_ports', 'available_ports'] as $field) {
                $station[$field] = trim((string) ($station[$field] ?? ''));
            }

            if (
                in_array('', array_intersect_key($station, array_flip(['code', 'name', 'province', 'region', 'status'])), true)
                || ! is_numeric($station['lat'])
                || ! is_numeric($station['lng'])
                || ! preg_match('/^\d+$/', $station['power_kw'])
                || ! preg_match('/^\d+$/', $station['total_ports'])
                || ! preg_match('/^\d+$/', $station['available_ports'])
            ) {
                continue;
            }

            $station['lat'] = (float) $station['lat'];
            $station['lng'] = (float) $station['lng'];
            $station['power_kw'] = (int) $station['power_kw'];
            $station['total_ports'] = (int) $station['total_ports'];
            $station['available_ports'] = (int) $station['available_ports'];

            if (
                $station['lat'] < -90
                || $station['lat'] > 90
                || $station['lng'] < -180
                || $station['lng'] > 180
                || $station['power_kw'] <= 0
                || $station['total_ports'] <= 0
                || $station['available_ports'] > $station['total_ports']
            ) {
                continue;
            }

            $stations[] = $station;
        }

        return $stations;
    } finally {
        fclose($handle);
    }
};

Route::get('/stations', function () use ($loadStations) {
    return view('stations.index', [
        'stations' => $loadStations(),
    ]);
})->name('stations.index');

Route::get('/api/stations', function () use ($loadStations) {
    $province = trim((string) request()->query('province', ''));
    $power = request()->query('power_kw');
    $status = trim((string) request()->query('status', ''));

    $stations = array_values(array_filter($loadStations(), static function (array $station) use ($province, $power, $status): bool {
        if ($province !== '' && $station['province'] !== $province) {
            return false;
        }

        if ($power !== null && $power !== '' && (! is_numeric($power) || (float) $station['power_kw'] !== (float) $power)) {
            return false;
        }

        if ($status !== '' && $station['status'] !== $status) {
            return false;
        }

        return true;
    }));

    return response()->json($stations);
});

Route::get('/api/stations/nearest', function () use ($loadStations) {
    $latitude = request()->query('lat');
    $longitude = request()->query('lng');

    if (
        ! is_numeric($latitude)
        || ! is_numeric($longitude)
        || (float) $latitude < -90
        || (float) $latitude > 90
        || (float) $longitude < -180
        || (float) $longitude > 180
    ) {
        return response()->json([
            'message' => 'lat and lng must be valid geographic coordinates.',
        ], 422);
    }

    $latitude = (float) $latitude;
    $longitude = (float) $longitude;
    $nearestStation = null;
    $nearestDistance = INF;

    foreach ($loadStations() as $station) {
        if ($station['status'] !== 'available') {
            continue;
        }

        $latitudeDelta = deg2rad($station['lat'] - $latitude);
        $longitudeDelta = deg2rad($station['lng'] - $longitude);
        $haversine = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($station['lat']))
            * sin($longitudeDelta / 2) ** 2;
        $distanceKm = 6371 * 2 * asin(min(1, sqrt($haversine))) * 1.3;

        if ($distanceKm < $nearestDistance) {
            $nearestDistance = $distanceKm;
            $nearestStation = $station;
        }
    }

    if ($nearestStation === null) {
        return response()->json([
            'message' => 'No available charging station was found.',
        ], 404);
    }

    return response()->json([
        'station' => $nearestStation,
        'estimated_distance_km' => round($nearestDistance, 2),
    ]);
});