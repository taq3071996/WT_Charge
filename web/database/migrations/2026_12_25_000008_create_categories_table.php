<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('name', 100);
            $table->timestamps();
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            // Tên, mã và mô tả viết thường, bỏ dấu, để gõ "pho thong" vẫn ra "Phổ thông".
            $table->text('search_text')->default('');
        });

        foreach (DB::table('packages')->get() as $package) {
            DB::table('packages')->where('id', $package->id)->update([
                'search_text' => Str::lower(Str::ascii("$package->code $package->name $package->description")),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn('search_text');
        });

        Schema::dropIfExists('categories');
    }
};
