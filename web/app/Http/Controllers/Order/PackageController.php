<?php

namespace App\Http\Controllers\Order;

use App\Models\Package;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PackageController
{
    private const FIELDS = ['id', 'code', 'name', 'description', 'kwh', 'price', 'validity_days'];

    /** GET /api/packages?min_kwh=&max_kwh=&min_price=&max_price=&min_days=&sort=price|-price|kwh|-kwh */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'min_kwh' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'max_kwh' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'min_price' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'max_price' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'min_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'sort' => ['nullable', 'in:price,-price,kwh,-kwh'],
        ]);

        $sort = $filters['sort'] ?? 'price';

        $packages = Package::active()
            ->when(isset($filters['min_kwh']), fn ($q) => $q->where('kwh', '>=', $filters['min_kwh']))
            ->when(isset($filters['max_kwh']), fn ($q) => $q->where('kwh', '<=', $filters['max_kwh']))
            ->when(isset($filters['min_price']), fn ($q) => $q->where('price', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn ($q) => $q->where('price', '<=', $filters['max_price']))
            ->when(isset($filters['min_days']), fn ($q) => $q->where('validity_days', '>=', $filters['min_days']))
            ->orderBy(ltrim($sort, '-'), str_starts_with($sort, '-') ? 'desc' : 'asc')
            ->orderBy('id')
            ->get(self::FIELDS);

        return response()->json(['data' => $packages]);
    }

    /** GET /api/packages/suggest?kwh=20: gói nhỏ nhất đủ dùng, cho trang lịch trình. */
    public function suggest(Request $request): JsonResponse
    {
        $data = $request->validate(['kwh' => ['required', 'numeric', 'gt:0', 'max:1000000']]);

        return response()->json(['data' => Package::smallestFor((float) $data['kwh'])?->only(self::FIELDS)]);
    }

    /** GET /api/packages/{id} */
    public function show(int $id): JsonResponse
    {
        return response()->json(['data' => Package::active()->findOrFail($id, self::FIELDS)]);
    }
}
