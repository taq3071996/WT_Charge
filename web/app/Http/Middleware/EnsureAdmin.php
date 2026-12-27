<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Chỉ quản trị viên được vào. Dùng sau middleware "auth". */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()->role === 'admin', 403, 'Bạn không có quyền vào trang quản trị.');

        return $next($request);
    }
}
