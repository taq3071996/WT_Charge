<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->decimal('kwh', 10, 3);
            $table->unsignedBigInteger('price'); // đồng, số nguyên
            $table->unsignedSmallInteger('validity_days');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'kwh']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
