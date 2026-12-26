<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Tạo lại CSDL bằng một lệnh: php artisan migrate:fresh --seed */
    public function run(): void
    {
        $this->call([PackageSeeder::class, MapDataSeeder::class]);

        // Tài khoản và đơn hàng demo chỉ dành cho máy phát triển.
        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
