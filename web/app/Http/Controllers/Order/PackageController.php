<?php

namespace App\Http\Controllers\Order;

use App\Models\Category;
use App\Models\Package;
use App\Services\Order\PackageSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PackageController
{
    private const FIELDS = ['id', 'category_id', 'code', 'name', 'description', 'kwh', 'price', 'validity_days'];

    /** GET /packages: trang tìm kiếm và lọc gói. */
    public function page(Request $request): View
    {
        // Bộ lọc nhập sai thì bỏ qua ô đó và báo lỗi, không làm hỏng cả trang.
        $validator = Validator::make($request->query(), PackageSearch::rules());
        $validator->fails();
        $filters = array_intersect_key($validator->valid(), PackageSearch::rules());

        return view('order.packages', [
            'packages' => PackageSearch::query($filters)->get(),
            'categories' => Category::orderBy('id')->get(),
            'filters' => $filters,
            'filterErrors' => $validator->errors(),
        ]);
    }

    /** GET /api/packages?q=&category=&min_kwh=&max_kwh=&min_price=&max_price=&min_days=&max_unit_price=&sort= */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(PackageSearch::rules());

        return response()->json(['data' => PackageSearch::query($filters)->get(self::FIELDS)]);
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
