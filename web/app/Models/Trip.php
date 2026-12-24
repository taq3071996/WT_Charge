<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'origin_lat' => 'float',
            'origin_lng' => 'float',
            'destination_lat' => 'float',
            'destination_lng' => 'float',
            'battery_kwh' => 'float',
            'consumption_kwh_per_100km' => 'float',
            'start_battery_percent' => 'float',
            'feasible' => 'boolean',
            'total_distance_km' => 'float',
            'total_charge_kwh' => 'float',
            'arrival_battery_percent' => 'float',
            'route_codes' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function suggestedPackage(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'suggested_package_id');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(TripStop::class)->orderBy('stop_order');
    }
}
