<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Kiểm tra trước khi thêm, vì phần tài khoản (Quân) có thể đã tạo cột này.
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', fn (Blueprint $table) => $table->string('role', 20)->default('customer')->index());
        }

        if (! Schema::hasColumn('users', 'phone')) {
            Schema::table('users', fn (Blueprint $table) => $table->string('phone', 20)->nullable());
        }
    }

    public function down(): void
    {
        // SQLite không bỏ được cột còn index, nên bỏ index trước.
        if (Schema::hasIndex('users', 'users_role_index')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropIndex('users_role_index'));
        }

        foreach (['role', 'phone'] as $column) {
            if (Schema::hasColumn('users', $column)) {
                Schema::table('users', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
};
