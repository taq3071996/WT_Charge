<?php

namespace App\Services\Order;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Lỗi nghiệp vụ báo được cho người dùng. API trả về mã 422 kèm lời giải thích. */
class OrderException extends RuntimeException
{
    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 422);
    }
}
