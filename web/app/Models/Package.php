<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'kwh' => 'float',
            'price' => 'integer',
            'validity_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Gói nhỏ nhất đang bán có đủ số kWh cần. Trả null nếu không gói nào đủ. */
    public static function smallestFor(float $kwh): ?self
    {
        return self::active()->where('kwh', '>=', $kwh)->orderBy('kwh')->orderBy('price')->first();
    }
}
