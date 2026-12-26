<?php

namespace App\Services\Order;

use App\Models\Package;
use Illuminate\Database\Eloquent\Builder;

/** Tìm kiếm, lọc và sắp xếp gói sạc. API đang dùng; trang danh sách gói cũng gọi được lớp này. */
class PackageSearch
{
    /** Mỗi cách sắp xếp: [cột, chiều]. Chỉ nhận đúng các giá trị ở đây, nên không chèn SQL được. */
    public const SORTS = [
        'price' => ['price', 'asc'],
        '-price' => ['price', 'desc'],
        'kwh' => ['kwh', 'asc'],
        '-kwh' => ['kwh', 'desc'],
        '-validity_days' => ['validity_days', 'desc'],
    ];

    public static function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:50'],
            'min_kwh' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'max_kwh' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'min_price' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'max_price' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'min_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'max_unit_price' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'sort' => ['nullable', 'in:'.implode(',', array_keys(self::SORTS))],
        ];
    }

    /** @param  array<string, mixed>  $filters  dữ liệu đã qua rules() */
    public static function query(array $filters): Builder
    {
        [$column, $direction] = self::SORTS[$filters['sort'] ?? 'price'];

        $query = Package::active()->with('category:id,slug,name');

        // Tách từng từ: "du lich 100" tìm gói có cả ba từ, không cần đứng liền nhau.
        foreach (preg_split('/\s+/', Package::normalize($filters['q'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            // SQLite cần ghi rõ ký tự thoát, nếu không % và _ người dùng gõ sẽ khớp mọi thứ.
            $query->whereRaw("search_text like ? escape '!'", ['%'.preg_replace('/[!%_]/', '!$0', $word).'%']);
        }

        return $query
            ->when(filled($filters['category'] ?? null), fn ($q) => $q->whereRelation('category', 'slug', $filters['category']))
            ->when(filled($filters['min_kwh'] ?? null), fn ($q) => $q->where('kwh', '>=', $filters['min_kwh']))
            ->when(filled($filters['max_kwh'] ?? null), fn ($q) => $q->where('kwh', '<=', $filters['max_kwh']))
            ->when(filled($filters['min_price'] ?? null), fn ($q) => $q->where('price', '>=', $filters['min_price']))
            ->when(filled($filters['max_price'] ?? null), fn ($q) => $q->where('price', '<=', $filters['max_price']))
            ->when(filled($filters['min_days'] ?? null), fn ($q) => $q->where('validity_days', '>=', $filters['min_days']))
            ->when(filled($filters['max_unit_price'] ?? null), fn ($q) => $q->whereRaw('price <= kwh * ?', [(int) $filters['max_unit_price']]))
            ->orderBy($column, $direction)
            ->orderBy('id');
    }
}
