<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Package;
use Illuminate\Database\Seeder;

/** Danh mục và gói mẫu. Giá và hạn dùng là số liệu giả định, cả nhóm chốt. */
class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [];
        foreach (['ca-nhan' => 'Cá nhân', 'du-lich' => 'Du lịch', 'doanh-nghiep' => 'Doanh nghiệp'] as $slug => $name) {
            $categories[$slug] = Category::updateOrCreate(['slug' => $slug], ['name' => $name])->id;
        }

        $packages = [
            // mã, danh mục, tên, kWh, giá (đồng), hạn dùng (ngày), mô tả
            ['START40', 'ca-nhan', 'Khởi đầu', 40, 160000, 30, 'Cho những chuyến đi ngắn'],
            ['PLUS100', 'du-lich', 'Phổ thông', 100, 380000, 60, 'Đủ cho vài chuyến liên tỉnh'],
            ['LONG250', 'du-lich', 'Đường dài', 250, 900000, 90, 'Cho người đi xa thường xuyên'],
            ['CITY70', 'ca-nhan', 'Thành phố', 70, 273000, 45, 'Cho người đi làm hằng ngày trong nội thành'],
            ['FAMILY150', 'du-lich', 'Gia đình', 150, 555000, 75, 'Cho gia đình đi du lịch cuối tuần'],
            ['FLEET600', 'doanh-nghiep', 'Đội xe', 600, 2040000, 180, 'Cho doanh nghiệp có nhiều xe'],
        ];

        foreach ($packages as [$code, $category, $name, $kwh, $price, $days, $description]) {
            Package::updateOrCreate(['code' => $code], [
                'category_id' => $categories[$category],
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
