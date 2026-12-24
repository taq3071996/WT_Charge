<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tên cột trùng với CSV của Nhi trong database/data để nạp thẳng.
        Schema::create('stations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('province', 80)->index();
            $table->string('region', 20);
            $table->decimal('lat', 9, 6);
            $table->decimal('lng', 9, 6);
            $table->decimal('power_kw', 6, 2);
            $table->unsignedSmallInteger('total_ports')->default(1);
            $table->unsignedSmallInteger('available_ports')->default(1);
            $table->string('status', 20)->default('available')->index(); // available | busy | maintenance
            $table->timestamps();
        });

        Schema::create('junctions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('province', 80);
            $table->string('region', 20);
            $table->decimal('lat', 9, 6);
            $table->decimal('lng', 9, 6);
            $table->timestamps();
        });

        // from_code / to_code trỏ tới stations.code HOẶC junctions.code,
        // nên không đặt được khóa ngoại; người nạp dữ liệu phải kiểm tra mã.
        Schema::create('roads', function (Blueprint $table) {
            $table->id();
            $table->string('from_code', 30);
            $table->string('to_code', 30)->index();
            $table->decimal('distance_km', 8, 2);
            $table->decimal('avg_speed_kmh', 5, 2);
            $table->timestamps();

            $table->unique(['from_code', 'to_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roads');
        Schema::dropIfExists('junctions');
        Schema::dropIfExists('stations');
    }
};
