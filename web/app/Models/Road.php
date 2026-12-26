<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Road extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'distance_km' => 'float',
            'avg_speed_kmh' => 'float',
        ];
    }
}
