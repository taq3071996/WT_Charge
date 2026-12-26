<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mỗi dòng là một gói khách đang sở hữu. Mua 2 gói giống nhau thì có 2 dòng.
        Schema::create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('package_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_item_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('unit_no'); // gói thứ mấy trong dòng đơn hàng
            $table->decimal('kwh_total', 10, 3);
            $table->decimal('kwh_remaining', 10, 3);
            $table->timestamp('expires_at');
            $table->timestamps();

            // Lớp chặn cuối: CSDL không cho cộng cùng một gói đã mua hai lần.
            $table->unique(['order_item_id', 'unit_no']);
            $table->index(['user_id', 'expires_at']);
        });

        Schema::create('charging_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_code', 100)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('station_id')->nullable()->constrained()->nullOnDelete();
            $table->string('station_code', 30); // giữ nguyên mã core gửi, kể cả khi web chưa có trạm
            $table->decimal('kwh', 10, 3);          // số trụ báo
            $table->decimal('kwh_deducted', 10, 3); // số đã trừ vào gói
            $table->decimal('kwh_excess', 10, 3)->default(0); // phần vượt, để quản trị viên xem
            $table->decimal('remaining_after', 12, 3); // để trả lại đúng kết quả cũ khi core gửi lặp
            $table->timestamp('started_at');
            $table->timestamp('ended_at');
            $table->timestamps();

            $table->index(['user_id', 'ended_at']);
        });

        // Phiên nào trừ vào gói nào, bao nhiêu: dùng để đối soát.
        Schema::create('charging_session_deductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('charging_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_package_id')->constrained()->restrictOnDelete();
            $table->decimal('kwh', 10, 3);

            $table->unique(['charging_session_id', 'user_package_id']);
        });

        // Lớp chặn ở CSDL: nếu code có lỗi, SQLite vẫn từ chối số kWh âm hoặc lớn hơn lúc mua.
        // SQLite không thêm được CHECK vào bảng đã có, nên dùng trigger.
        if (DB::getDriverName() === 'sqlite') {
            foreach (['INSERT', 'UPDATE'] as $event) {
                DB::unprepared("
                    CREATE TRIGGER user_packages_kwh_check_$event BEFORE $event ON user_packages
                    WHEN NEW.kwh_remaining < 0 OR NEW.kwh_remaining > NEW.kwh_total
                    BEGIN SELECT RAISE(ABORT, 'kwh_remaining must be between 0 and kwh_total'); END
                ");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('charging_session_deductions');
        Schema::dropIfExists('charging_sessions');
        Schema::dropIfExists('user_packages');
    }
};
