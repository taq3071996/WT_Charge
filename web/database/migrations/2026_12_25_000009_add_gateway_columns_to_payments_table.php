<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Lưu lại kết quả cổng thanh toán báo về, để tra soát khi có khiếu nại.
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway_transaction_no', 50)->nullable();
            $table->string('gateway_response_code', 10)->nullable();
            $table->string('bank_code', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['gateway_transaction_no', 'gateway_response_code', 'bank_code']);
        });
    }
};
