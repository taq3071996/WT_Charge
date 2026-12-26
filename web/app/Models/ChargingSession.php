<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ChargingSession extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'kwh' => 'float',
            'kwh_deducted' => 'float',
            'kwh_excess' => 'float',
            'remaining_after' => 'float',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /** Các phiên sạc vượt số kWh còn lại, cho trang quản trị. */
    public function scopeWithExcess(Builder $query): Builder
    {
        return $query->where('kwh_excess', '>', 0);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function deductedPackages(): BelongsToMany
    {
        return $this->belongsToMany(UserPackage::class, 'charging_session_deductions')->withPivot('kwh');
    }
}
