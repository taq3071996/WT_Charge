<?php

namespace WtcApp;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Http;

/** Gọi Core (MoPhong) thay cho người dùng đã đăng nhập. Điện thoại không bao giờ nói chuyện thẳng với Core. */
class CoreClient
{
    public const DEFAULT_BATTERY_KWH = 60;

    public const OFFLINE = 'Hệ thống trụ sạc đang tạm ngắt. Vui lòng thử lại sau.';

    /** Trả về trường "data" của Core. Core báo lỗi thì chuyển nguyên lỗi đó cho App. */
    public function call(string $method, string $path, ?User $user = null, array $body = [], ?Vehicle $vehicle = null): mixed
    {
        $headers = ['X-App-Key' => hash_hmac('sha256', 'wt-charge-app-gateway', (string) config('charging.internal_keys.sessions'))];

        if ($user) {
            $headers['X-App-User'] = base64_encode(json_encode([
                'id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'role' => $user->role,
                'battery_kwh' => $vehicle?->battery_kwh ?? self::DEFAULT_BATTERY_KWH,
            ]));
        }

        try {
            $response = Http::withHeaders($headers)->connectTimeout(2)->timeout(12)
                ->send($method, rtrim(getenv('WTC_CORE_URL') ?: 'http://core:8100', '/').$path,
                    $method === 'GET' ? [] : ['json' => (object) $body]);
        } catch (ConnectionException) {
            $this->fail(503, self::OFFLINE);
        }

        if ($response->successful()) {
            return $response->json('data');
        }

        // Core không tin máy chủ App (sai khóa hoặc sai chế độ): lỗi cài đặt, không phải khách hết phiên đăng nhập.
        if ($response->status() === 401) {
            report(new \RuntimeException('Core từ chối App: '.$response->body()));
            $this->fail(503, self::OFFLINE);
        }

        throw new HttpResponseException(response()->json($response->json() ?? ['message' => self::OFFLINE], $response->status()));
    }

    /** Như call(), nhưng trả null khi Core tắt hoặc lỗi, cho những chỗ không bắt buộc cần Core. */
    public function tryCall(string $method, string $path, ?User $user = null, bool &$online = true): mixed
    {
        try {
            return $this->call($method, $path, $user);
        } catch (HttpResponseException) {
            $online = false;

            return null;
        }
    }

    private function fail(int $status, string $message): never
    {
        throw new HttpResponseException(response()->json(['message' => $message], $status));
    }
}
