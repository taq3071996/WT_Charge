<?php

namespace App\Http\Controllers\Account;

use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Trang tài khoản, phần "Xe của tôi". Khách chỉ thấy và sửa được xe của mình. */
class VehicleController
{
    /** GET /account */
    public function index(Request $request): View
    {
        return view('account.index', [
            'user' => $request->user(),
            'vehicles' => Vehicle::where('user_id', $request->user()->id)->orderBy('id')->get(),
        ]);
    }

    /** POST /account/vehicles */
    public function store(Request $request): RedirectResponse
    {
        Vehicle::create($this->validated($request, 'vehicle-new') + ['user_id' => $request->user()->id]);

        return $this->back('Đã thêm xe.');
    }

    /** PUT /account/vehicles/{vehicle} */
    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $this->mustOwn($request, $vehicle);
        $vehicle->update($this->validated($request, "vehicle-$vehicle->id"));

        return $this->back('Đã cập nhật xe.');
    }

    /** DELETE /account/vehicles/{vehicle}: chuyến đi đã lưu vẫn còn, vì đã chép thông số xe. */
    public function destroy(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $this->mustOwn($request, $vehicle);
        $vehicle->delete();

        return $this->back('Đã xóa xe.');
    }

    /** Mỗi form có túi lỗi riêng ($bag), để trang biết cần mở lại form nào. */
    private function validated(Request $request, string $bag): array
    {
        return $request->validateWithBag($bag, [
            'name' => ['required', 'string', 'max:100'],
            'license_plate' => ['nullable', 'string', 'max:20'],
            'battery_kwh' => ['required', 'numeric', 'min:1', 'max:300'],
            'consumption_kwh_per_100km' => ['required', 'numeric', 'min:1', 'max:100'],
        ], [
            'required' => 'Vui lòng nhập :attribute.',
            'numeric' => ':Attribute phải là số.',
            'name.max' => 'Tên xe quá dài.',
            'license_plate.max' => 'Biển số quá dài.',
            'battery_kwh.*' => 'Dung lượng pin phải là số từ 1 đến 300 kWh.',
            'consumption_kwh_per_100km.*' => 'Mức tiêu hao phải là số từ 1 đến 100 kWh/100 km.',
        ], [
            'name' => 'tên xe',
        ]);
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->to(route('account').'#xe-cua-toi')->with('ok', $message);
    }

    // Trả 404 thay vì 403 để không lộ rằng xe đó có tồn tại.
    private function mustOwn(Request $request, Vehicle $vehicle): void
    {
        abort_unless($vehicle->user_id === $request->user()->id, 404);
    }
}
