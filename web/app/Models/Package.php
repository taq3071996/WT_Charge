<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Package extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['search_text'];

    protected function casts(): array
    {
        return [
            'kwh' => 'float',
            'price' => 'integer',
            'validity_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Mỗi lần lưu gói thì cập nhật luôn chuỗi tìm kiếm.
        static::saving(function (Package $package) {
            $package->search_text = self::normalize("$package->code $package->name $package->description");
        });
    }

    /** Viết thường và bỏ dấu tiếng Việt. */
    public static function normalize(string $text): string
    {
        return Str::lower(Str::ascii($text));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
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
