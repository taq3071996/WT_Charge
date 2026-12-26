<?php

namespace App\Http\Controllers\Order;

use App\Models\ChargingSession;
use App\Models\Station;
use App\Services\Order\QuotaService;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Nút "mô phỏng phiên sạc": đóng vai core khi core chưa sẵn sàng. */
class ChargingSimulatorController
{
    /** GET /demo/charging */
    public function show(Request $request, QuotaService $quota): View
    {
        $this->mustBeEnabled();

        return view('charging.simulate', [
            'remaining' => $quota->remaining($request->user()->id),
            'stations' => Station::where('status', '!=', 'maintenance')->orderBy('name')->get(['code', 'name']),
            'sessions' => ChargingSession::where('user_id', $request->user()->id)->latest('id')->limit(10)->get(),
            // Sinh mã khi mở trang: bấm đúp hoặc gửi lại form vẫn là cùng một phiên.
            'sessionCode' => 'SIM-'.Str::ulid(),
        ]);
    }

    /** POST /demo/charging */
    public function store(Request $request): RedirectResponse
    {
        $this->mustBeEnabled();

        $data = $request->validate([
            'session_code' => ['required', 'string', 'starts_with:SIM-', 'max:100'],
            'station_code' => ['required', 'exists:stations,code'],
            'kwh' => ['required', 'numeric', 'gt:0', 'max:200'],
        ]);

        $response = $this->callInternalApi($data + [
            'user_id' => $request->user()->id,
            'started_at' => now()->subMinutes(30)->toIso8601String(),
            'ended_at' => now()->toIso8601String(),
        ]);

        $body = json_decode($response->getContent(), true);

        return $response->isOk()
            ? back()->with('result', $body)
            : back()->withErrors(['api' => $body['message'] ?? 'API nội bộ báo lỗi.']);
    }

    /**
     * Gửi request qua đúng địa chỉ, khóa và kiểm tra mà core sẽ dùng, nhưng ngay trong
     * tiến trình này. Gọi HTTP về chính mình có thể treo khi chạy `php artisan serve`.
     */
    private function callInternalApi(array $payload)
    {
        $original = request();

        $internal = Request::create('/api/internal/charging-sessions', 'POST', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_INTERNAL_KEY' => (string) config('charging.internal_keys.sessions'),
        ], content: json_encode($payload));

        try {
            return app(Kernel::class)->handle($internal);
        } finally {
            app()->instance('request', $original);
        }
    }

    private function mustBeEnabled(): void
    {
        abort_unless(config('charging.simulator_enabled'), 404);
    }
}
