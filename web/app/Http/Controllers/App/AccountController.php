<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Account\VehicleController;
use App\Http\Controllers\Auth\AuthController;
use App\Models\Vehicle;
use App\Services\Order\QuotaService;
use App\Services\Order\VnpayService;
use App\Services\Shop\Cart;
use App\Services\Charging\CoreClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Tài khoản và xe. Kiểm tra dữ liệu và chặn dò mật khẩu dùng lại đúng controller của web. */
class AccountController
{
    public function __construct(
        private AuthController $auth,
        private VehicleController $vehicles,
        private QuotaService $quota,
        private Cart $cart,
        private CoreClient $core,
        private VnpayService $vnpay,
    ) {}

    /** GET /api/app/summary: những gì App hỏi lại đều đặn để khớp với web. */
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $isCustomer = $user && $user->role !== 'admin';
        $online = true;
        $active = $isCustomer ? $this->core->tryCall('GET', '/api/my/active-session', $user, $online) : null;

        return response()->json([
            'user' => $user?->only(['id', 'name', 'email', 'phone', 'role']),
            'remaining_kwh' => $isCustomer ? $this->quota->remaining($user->id) : null,
            'cart_count' => $isCustomer ? $this->cart->count() : 0,
            'active_session' => $active,
            'core_online' => $online,
            'payments' => [
                'test' => (bool) config('charging.test_payment_enabled'),
                'vnpay' => $this->vnpay->isConfigured(),
            ],
            'demo' => app()->isLocal(),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        abort_if($request->user() !== null, 409, 'Bạn đang đăng nhập rồi.');
        $this->auth->register($request);

        return response()->json(['ok' => true], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $request->merge(['remember' => true]); // App mở từ màn hình chính, không bắt đăng nhập lại
        $this->auth->login($request);

        return response()->json(['ok' => true]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request);

        return response()->json(['ok' => true]);
    }

    public function vehicles(Request $request): JsonResponse
    {
        return response()->json(['data' => Vehicle::where('user_id', $request->user()->id)->orderBy('id')->get()]);
    }

    public function storeVehicle(Request $request): JsonResponse
    {
        $this->vehicles->store($request);

        return $this->vehicles($request)->setStatusCode(201);
    }

    public function updateVehicle(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->vehicles->update($request, $vehicle);

        return $this->vehicles($request);
    }

    public function destroyVehicle(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->vehicles->destroy($request, $vehicle);

        return $this->vehicles($request);
    }
}
