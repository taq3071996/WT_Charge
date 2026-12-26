<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripStop extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'distance_from_start_km' => 'float',
            'arrival_battery_percent' => 'float',
            'departure_battery_percent' => 'float',
            'charge_kwh' => 'float',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }
}
