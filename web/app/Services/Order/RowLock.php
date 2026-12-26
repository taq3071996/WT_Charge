<?php

namespace App\Services\Order;

use Illuminate\Support\Facades\DB;

/**
 * Giữ quyền ghi từ đầu transaction, để hai yêu cầu đến cùng lúc phải xếp hàng.
 *
 * SQLite không có SELECT ... FOR UPDATE. Bù lại, nó chỉ cho một transaction ghi tại một
 * thời điểm. Ghi một lần không đổi dữ liệu TRƯỚC khi đọc thì yêu cầu đến sau phải chờ
 * yêu cầu trước xong, rồi mới đọc và thấy dữ liệu mới nhất.
 */
class RowLock
{
    public static function acquire(string $table, int $id): void
    {
        DB::table($table)->where('id', $id)->update(['id' => $id]);
    }
}
