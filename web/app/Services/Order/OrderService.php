<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    /**
     * Tạo đơn chờ thanh toán. Giá luôn lấy từ CSDL, không tin giá trình duyệt gửi lên.
     *
     * @param  array<int, array{package_id: int, quantity: int}>  $items
     * @param  array{name?: ?string, phone?: ?string, email?: ?string}  $customer  bỏ trống thì lấy theo hồ sơ
     */
    public function create(User $user, array $items, array $customer = []): Order
    {
        // Gộp các dòng trùng gói: [package_id => tổng số lượng]
        $quantities = [];
        foreach ($items as $item) {
            $id = (int) $item['package_id'];
            $quantities[$id] = ($quantities[$id] ?? 0) + (int) $item['quantity'];
        }

        if ($quantities === [] || min($quantities) < 1) {
            throw new OrderException('Giỏ hàng trống hoặc số lượng không hợp lệ.');
        }

        return DB::transaction(function () use ($user, $quantities, $customer) {
            $packages = Package::active()->whereIn('id', array_keys($quantities))->get();

            if ($packages->count() !== count($quantities)) {
                throw new OrderException('Có gói không tồn tại hoặc đã ngừng bán.');
            }

            $order = Order::create([
                'code' => 'TMP-'.Str::random(20), // thay bằng mã thật ngay bên dưới
                'user_id' => $user->id,
                'customer_name' => $customer['name'] ?? $user->name,
                'customer_phone' => $customer['phone'] ?? $user->phone,
                'customer_email' => $customer['email'] ?? $user->email,
                'status' => Order::PENDING,
                'total_amount' => $packages->sum(fn (Package $p) => $p->price * $quantities[$p->id]),
                'total_kwh' => $packages->sum(fn (Package $p) => $p->kwh * $quantities[$p->id]),
            ]);

            // Mã đơn dạng WT-1001, lấy từ id nên không bao giờ trùng.
            $order->update(['code' => 'WT-'.(1000 + $order->id)]);

            foreach ($packages as $package) {
                $order->items()->create([
                    'package_id' => $package->id,
                    'package_name' => $package->name,
                    'unit_price' => $package->price,
                    'unit_kwh' => $package->kwh,
                    'validity_days' => $package->validity_days,
                    'quantity' => $quantities[$package->id],
                    'line_total' => $package->price * $quantities[$package->id],
                ]);
            }

            return $order->load('items');
        }, attempts: 5); // SQLite báo bận thì làm lại
    }

    public function cancel(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            RowLock::acquire('orders', $order->id);
            $order = Order::findOrFail($order->id);

            if ($order->status !== Order::PENDING) {
                throw new OrderException('Chỉ hủy được đơn đang chờ thanh toán.');
            }

            $order->update(['status' => Order::CANCELLED]);

            return $order;
        });
    }
}
