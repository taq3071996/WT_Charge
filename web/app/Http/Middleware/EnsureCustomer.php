<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Theo bảng phân quyền, tài khoản quản trị không mua gói. Dùng sau middleware "auth". */
class EnsureCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()->role === 'admin', 403, 'Tài khoản quản trị không mua gói.');

        return $next($request);
    }
}
