<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPackage extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'kwh_total' => 'float',
            'kwh_remaining' => 'float',
            'expires_at' => 'datetime',
        ];
    }

    /** Gói còn kWh và còn hạn tại lúc này. */
    public function scopeUsable(Builder $query): Builder
    {
        return $query->where('kwh_remaining', '>', 0)->where('expires_at', '>', now());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
