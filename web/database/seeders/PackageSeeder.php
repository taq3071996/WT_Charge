<?php

namespace Database\Seeders;

use App\Models\Package;
use Illuminate\Database\Seeder;

/** Ba gói mẫu, lấy theo wireframe cửa hàng của Tài. Giá và hạn dùng là số liệu giả định, cả nhóm chốt. */
class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            // mã, tên, kWh, giá (đồng), hạn dùng (ngày), mô tả
            ['START40', 'Khởi đầu', 40, 160000, 30, 'Cho những chuyến đi ngắn'],
            ['PLUS100', 'Phổ thông', 100, 380000, 60, 'Đủ cho vài chuyến liên tỉnh'],
            ['LONG250', 'Đường dài', 250, 900000, 90, 'Cho người đi xa thường xuyên'],
        ];

        foreach ($packages as [$code, $name, $kwh, $price, $days, $description]) {
            Package::updateOrCreate(['code' => $code], [
                'name' => $name,
                'kwh' => $kwh,
                'price' => $price,
                'validity_days' => $days,
                'description' => $description,
                'is_active' => true,
            ]);
        }
    }
}
