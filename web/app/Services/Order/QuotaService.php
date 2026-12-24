<?php

namespace App\Services\Order;

use App\Models\ChargingSession;
use App\Models\Order;
use App\Models\Station;
use App\Models\User;
use App\Models\UserPackage;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Cộng, trừ và tính số kWh còn lại của khách. */
class QuotaService
{
    /** Tổng kWh còn lại của các gói còn hạn. */
    public function remaining(int $userId): float
    {
        return round((float) UserPackage::where('user_id', $userId)->usable()->sum('kwh_remaining'), 3);
    }

    /** Cộng kWh của đơn đã thanh toán. Chỉ gọi bên trong transaction của PaymentService::confirm. */
    public function creditOrder(Order $order): void
    {
        foreach ($order->items as $item) {
            for ($unit = 1; $unit <= $item->quantity; $unit++) {
                UserPackage::create([
                    'user_id' => $order->user_id,
                    'package_id' => $item->package_id,
                    'order_item_id' => $item->id,
                    'unit_no' => $unit,
                    'kwh_total' => $item->unit_kwh,
                    'kwh_remaining' => $item->unit_kwh,
                    'expires_at' => now()->addDays($item->validity_days),
                ]);
            }
        }
    }

    /**
     * Ghi một phiên sạc và trừ kWh. Gửi lại cùng session_code thì trả kết quả cũ.
     *
     * @param  array{session_code: string, user_id: int, station_code: string, kwh: float, started_at: string, ended_at: string}  $data
     */
    public function recordSession(array $data): ChargingSession
    {
        try {
            return DB::transaction(fn () => $this->findSession($data) ?? $this->deduct($data));
        } catch (UniqueConstraintViolationException $e) {
            // Hai lời gọi cùng mã đến đúng một lúc: lời gọi thua đọc lại kết quả của lời gọi thắng.
            return $this->findSession($data) ?? throw $e;
        }
    }

    private function findSession(array $data): ?ChargingSession
    {
        $session = ChargingSession::where('session_code', $data['session_code'])->first();

        if ($session && $session->user_id !== (int) $data['user_id']) {
            throw new OrderException('session_code này đã dùng cho tài khoản khác.');
        }

        return $session;
    }

    private function deduct(array $data): ChargingSession
    {
        // Khóa dòng khách hàng: các phiên của cùng một khách phải trừ lần lượt.
        User::lockForUpdate()->findOrFail($data['user_id']);

        // Trong lúc chờ khóa, một lời gọi khác có thể đã ghi xong phiên này.
        if ($existing = $this->findSession($data)) {
            return $existing;
        }

        $timezone = config('app.timezone');
        $startedAt = CarbonImmutable::parse($data['started_at'])->setTimezone($timezone);
        $endedAt = CarbonImmutable::parse($data['ended_at'])->setTimezone($timezone);

        // Tính bằng Wh (số nguyên) để không bị sai số của số thực.
        $needWh = $this->toWh($data['kwh']);
        $leftWh = $needWh;
        $deductions = [];

        // Gói sắp hết hạn trừ trước. Xét hạn tại lúc BẮT ĐẦU sạc, vì core có thể
        // báo muộn do lỗi mạng và khi đó gói vừa mới hết hạn.
        $packages = UserPackage::where('user_id', $data['user_id'])
            ->where('kwh_remaining', '>', 0)
            ->where('expires_at', '>', $startedAt)
            ->orderBy('expires_at')
            ->orderBy('id')
            ->get();

        foreach ($packages as $package) {
            if ($leftWh === 0) {
                break;
            }

            $availableWh = $this->toWh($package->kwh_remaining);
            $takeWh = min($availableWh, $leftWh);

            $package->update(['kwh_remaining' => ($availableWh - $takeWh) / 1000]);
            $deductions[$package->id] = ['kwh' => $takeWh / 1000];
            $leftWh -= $takeWh;
        }

        $session = ChargingSession::create([
            'session_code' => $data['session_code'],
            'user_id' => $data['user_id'],
            'station_id' => Station::where('code', $data['station_code'])->value('id'),
            'station_code' => $data['station_code'],
            'kwh' => $needWh / 1000,
            'kwh_deducted' => ($needWh - $leftWh) / 1000,
            'kwh_excess' => $leftWh / 1000,
            'remaining_after' => $this->remaining((int) $data['user_id']),
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
        ]);

        $session->deductedPackages()->attach($deductions);

        return $session;
    }

    private function toWh(float|string $kwh): int
    {
        return (int) round((float) $kwh * 1000);
    }
}
