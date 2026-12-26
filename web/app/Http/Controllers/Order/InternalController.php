<?php

namespace App\Http\Controllers\Order;

use App\Models\User;
use App\Services\Order\QuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Hai API nối web với core. Thống nhất với Sơn trước khi đổi tên trường. */
class InternalController
{
    /** GET /api/internal/users/{id}/quota */
    public function quota(int $id, QuotaService $quota): JsonResponse
    {
        abort_unless(User::whereKey($id)->exists(), 404, 'Không có tài khoản này.');

        return response()->json(['max_kwh' => $quota->remaining($id)]);
    }

    /** POST /api/internal/charging-sessions */
    public function storeSession(Request $request, QuotaService $quota): JsonResponse
    {
        $data = $request->validate([
            'session_code' => ['required', 'string', 'max:100'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'station_code' => ['required', 'string', 'max:30'],
            'kwh' => ['required', 'numeric', 'min:0', 'max:1000'],
            'started_at' => ['required', 'date'],
            'ended_at' => ['required', 'date', 'after_or_equal:started_at'],
        ]);

        $session = $quota->recordSession($data);

        return response()->json([
            'session_code' => $session->session_code,
            'kwh' => $session->kwh,
            'deducted_kwh' => $session->kwh_deducted,
            'excess_kwh' => $session->kwh_excess,
            'remaining_kwh' => $session->remaining_after,
        ]);
    }
}
