<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            // Thông tin người mua nhập ở trang đặt hàng, có thể khác hồ sơ.
            $table->string('customer_name', 100);
            $table->string('customer_phone', 20)->nullable();
            $table->string('customer_email');
            $table->string('status', 20)->default('pending'); // pending | paid | cancelled
            $table->unsignedBigInteger('total_amount');
            $table->decimal('total_kwh', 12, 3);
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'paid_at']);
        });

        // Chép tên, giá, kWh, hạn dùng tại lúc mua: sửa gói sau này không đổi đơn cũ.
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->string('package_name', 100);
            $table->unsignedBigInteger('unit_price');
            $table->decimal('unit_kwh', 10, 3);
            $table->unsignedSmallInteger('validity_days');
            $table->unsignedSmallInteger('quantity');
            $table->unsignedBigInteger('line_total');
            $table->timestamps();

            $table->unique(['order_id', 'package_id']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('transaction_ref', 60)->unique();
            $table->string('method', 20)->default('test');
            $table->string('status', 20)->default('pending'); // pending | success | failed
            $table->unsignedBigInteger('amount');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
