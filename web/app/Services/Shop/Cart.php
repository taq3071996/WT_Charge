<?php

namespace App\Services\Shop;

use App\Models\Package;
use Illuminate\Support\Collection;

/**
 * Giỏ hàng lưu trong session "cart", dạng [mã gói => số lượng].
 * Trang đặt hàng đọc cùng session này, nên không đổi tên hay cấu trúc.
 */
class Cart
{
    public const MAX_QUANTITY = 10;

    /** @return array<int, int> */
    public function items(): array
    {
        return session('cart', []);
    }

    public function count(): int
    {
        return array_sum($this->items());
    }

    /** Thêm vào số lượng đang có. Trả false nếu vượt mức tối đa, khi đó giỏ giữ nguyên. */
    public function add(int $packageId, int $quantity): bool
    {
        $total = ($this->items()[$packageId] ?? 0) + $quantity;

        if ($total > self::MAX_QUANTITY) {
            return false;
        }

        $this->put($packageId, $total);

        return true;
    }

    public function put(int $packageId, int $quantity): void
    {
        session(['cart' => [$packageId => $quantity] + $this->items()]);
    }

    public function remove(int $packageId): void
    {
        session(['cart' => array_diff_key($this->items(), [$packageId => true])]);
    }

    public function clear(): void
    {
        session()->forget('cart');
    }

    /**
     * Các dòng trong giỏ, giá đọc từ CSDL. Gói đã ngừng bán không có trong kết quả.
     *
     * @return Collection<int, array{package: Package, quantity: int, total: int}>
     */
    public function lines(): Collection
    {
        $items = $this->items();

        return Package::active()->whereIn('id', array_keys($items))->orderBy('id')->get()
            ->map(fn (Package $package) => [
                'package' => $package,
                'quantity' => $items[$package->id],
                'total' => $package->price * $items[$package->id],
            ]);
    }
}
