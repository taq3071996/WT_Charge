<?php

namespace App\Services\TripPlanner;

use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;

class TripPersistenceService
{
    public function save(
        User $user,
        array $data,
        array $stops = []
    ): Trip {
        return DB::transaction(function () use (
            $user,
            $data,
            $stops
        ) {
            $vehicleId = $data['vehicle_id'] ?? null;

            if ($vehicleId !== null) {
                Vehicle::query()
                    ->where('user_id', $user->id)
                    ->findOrFail($vehicleId);
            }

            $trip = Trip::create([
                'user_id' => $user->id,
                'vehicle_id' => $vehicleId,
                'vehicle_name' => $data['vehicle_name'] ?? null,
                'suggested_package_id' =>$data['suggested_package_id'] ?? null,

                'origin_name' => $data['origin_name'],
                'origin_lat' => $data['origin_lat'],
                'origin_lng' => $data['origin_lng'],

                'destination_name' => $data['destination_name'],
                'destination_lat' => $data['destination_lat'],
                'destination_lng' => $data['destination_lng'],

                'battery_kwh' => $data['battery_kwh'],
                'consumption_kwh_per_100km' =>
                    $data['consumption_kwh_per_100km'],

                'start_battery_percent' =>
                    $data['start_battery_percent'],

                'feasible' => $data['feasible'],
                'reason' => $data['reason'] ?? null,

                'total_distance_km' =>
                    $data['total_distance_km'] ?? null,

                'driving_minutes' =>
                    $data['driving_minutes'] ?? null,

                'charging_minutes' =>
                    $data['charging_minutes'] ?? null,

                'total_charge_kwh' =>
                    $data['total_charge_kwh'] ?? null,

                'arrival_battery_percent' =>
                    $data['arrival_battery_percent'] ?? null,

                'route_codes' =>
                    $data['route_codes'] ?? null,
            ]);

            foreach (array_values($stops) as $index => $stop) {
                $trip->stops()->create([
                    'station_id' => $stop['station_id'],
                    'stop_order' => $index + 1,

                    'distance_from_start_km' =>
                        $stop['distance_from_start_km'],

                    'arrival_battery_percent' =>
                        $stop['arrival_battery_percent'],

                    'departure_battery_percent' =>
                        $stop['departure_battery_percent'],

                    'charge_kwh' => $stop['charge_kwh'],
                    'charge_minutes' => $stop['charge_minutes'],
                ]);
            }

            return $trip->load([
                'vehicle',
                'suggestedPackage',
                'stops',
            ]);
        });
    }
}
