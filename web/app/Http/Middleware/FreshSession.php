<?php

namespace App\Http\Middleware;

use App\Support\TouchOnlySessionHandler;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * App hỏi dữ liệu liên tục, mà Laravel ghi lại toàn bộ phiên ở cuối mỗi yêu cầu. Một yêu cầu đọc chạy chậm
 * có thể ghi đè giỏ hàng vừa thêm. Vì vậy, yêu cầu GET chỉ gia hạn phiên chứ không ghi lại nội dung.
 */
class FreshSession
{
    public function handle(Request $request, Closure $next): Response
    {
        config(['app.debug' => false]); // App hay mở qua tunnel: API không trả chi tiết mã nguồn khi có lỗi
        $session = $request->session();
        $id = $session->getId();
        $response = $next($request);

        // Phiên mới, hoặc vừa đăng nhập lại bằng "ghi nhớ", thì vẫn phải lưu như bình thường.
        if ($request->isMethod('GET') && $session->getId() === $id && ! Auth::viaRemember()
            && $session->getHandler()->read($id) !== '') {
            $session->setHandler(new TouchOnlySessionHandler($session->getHandler()));
        }

        return $response;
    }

    /** Trả lại nơi lưu gốc, phòng khi tiến trình phục vụ tiếp yêu cầu khác. */
    public function terminate(Request $request): void
    {
        $handler = $request->hasSession() ? $request->session()->getHandler() : null;

        if ($handler instanceof TouchOnlySessionHandler) {
            $request->session()->setHandler($handler->inner);
        }
    }
}
