<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('honor_individuals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('honor_id')->constrained('honors')->cascadeOnDelete();
            $table->string('name');
            $table->string('position')->nullable(); // Chức vụ
            $table->text('detail')->nullable(); // Chi tiết thành tích
            $table->foreignId('image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('honor_individuals');
    }
};
