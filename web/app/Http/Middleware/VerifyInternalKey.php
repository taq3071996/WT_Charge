<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Chỉ cho core gọi API nội bộ khi gửi đúng khóa trong header X-Internal-Key. */
class VerifyInternalKey
{
    public function handle(Request $request, Closure $next, string $api): Response
    {
        $expected = (string) config("charging.internal_keys.$api");
        $given = (string) $request->header('X-Internal-Key');

        // Quên đặt khóa trong .env thì từ chối, không được mở cửa.
        // hash_equals so sánh không để lộ khóa qua thời gian phản hồi.
        if ($expected === '' || ! hash_equals($expected, $given)) {
            return response()->json(['message' => 'Sai hoặc thiếu X-Internal-Key.'], 401);
        }

        return $next($request);
    }
}
