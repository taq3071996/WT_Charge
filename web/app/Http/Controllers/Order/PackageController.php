<?php

namespace App\Http\Controllers\Order;

use App\Models\Category;
use App\Models\Package;
use App\Services\Order\PackageSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PackageController
{
    private const FIELDS = ['id', 'category_id', 'code', 'name', 'description', 'kwh', 'price', 'validity_days'];

    /** GET /api/packages?q=&category=&min_kwh=&max_kwh=&min_price=&max_price=&min_days=&max_unit_price=&sort= */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(PackageSearch::rules());

        return response()->json(['data' => PackageSearch::query($filters)->get(self::FIELDS)]);
    }

    /** GET /api/categories */
    public function categories(): JsonResponse
    {
        return response()->json(['data' => Category::orderBy('id')->get(['id', 'slug', 'name'])]);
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
        return response()->json(['data' => Package::active()->with('category:id,slug,name')->findOrFail($id, self::FIELDS)]);
    }
}
