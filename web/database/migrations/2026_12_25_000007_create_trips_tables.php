<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('suggested_package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->string('origin_name', 150);
            $table->decimal('origin_lat', 9, 6);
            $table->decimal('origin_lng', 9, 6);
            $table->string('destination_name', 150);
            $table->decimal('destination_lat', 9, 6);
            $table->decimal('destination_lng', 9, 6);
            // Chép thông số xe lúc lập lịch, để chuyến cũ không đổi khi sửa xe.
            $table->decimal('battery_kwh', 6, 2);
            $table->decimal('consumption_kwh_per_100km', 5, 2);
            $table->decimal('start_battery_percent', 5, 2);
            $table->boolean('feasible');
            $table->string('reason')->nullable(); // lý do khi feasible = false
            $table->decimal('total_distance_km', 8, 2)->nullable();
            $table->unsignedInteger('driving_minutes')->nullable();
            $table->unsignedInteger('charging_minutes')->nullable();
            $table->decimal('total_charge_kwh', 10, 3)->nullable();
            $table->decimal('arrival_battery_percent', 5, 2)->nullable();
            $table->json('route_codes')->nullable(); // các đỉnh đi qua, để vẽ lại tuyến
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('trip_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('station_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('stop_order');
            $table->decimal('distance_from_start_km', 8, 2);
            $table->decimal('arrival_battery_percent', 5, 2);
            $table->decimal('departure_battery_percent', 5, 2);
            $table->decimal('charge_kwh', 10, 3);
            $table->unsignedInteger('charge_minutes');
            $table->timestamps();

            $table->unique(['trip_id', 'stop_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_stops');
        Schema::dropIfExists('trips');
    }
};
