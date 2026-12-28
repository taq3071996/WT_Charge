<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use SessionHandlerInterface;

/** Bọc nơi lưu phiên của Laravel: ghi thì chỉ cập nhật thời điểm hoạt động, giữ nguyên nội dung. */
class TouchOnlySessionHandler implements SessionHandlerInterface
{
    public function __construct(public readonly SessionHandlerInterface $inner) {}

    public function write(string $id, string $data): bool
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('id', $id)->update(['last_activity' => now()->getTimestamp()]);
        }

        return true;
    }

    public function read(string $id): string|false
    {
        return $this->inner->read($id);
    }

    public function open(string $path, string $name): bool
    {
        return $this->inner->open($path, $name);
    }

    public function close(): bool
    {
        return $this->inner->close();
    }

    public function destroy(string $id): bool
    {
        return $this->inner->destroy($id);
    }

    public function gc(int $max_lifetime): int|false
    {
        return $this->inner->gc($max_lifetime);
    }
}
