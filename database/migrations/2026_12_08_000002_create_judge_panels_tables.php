<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tổ chấm thi: lĩnh vực phụ trách và thành viên (tổ trưởng, tổ phó, thành viên). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('judge_panels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->json('category_ids')->nullable(); // lĩnh vực phụ trách
            $table->text('note')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('judge_panel_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('judge_panel_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('judge_id'); // id trong bảng competition_{id}_judges
            $table->string('role', 20)->default('member'); // leader | deputy | member
            $table->timestamps();
            $table->unique(['judge_panel_id', 'judge_id']);
            $table->index('judge_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('judge_panel_members');
        Schema::dropIfExists('judge_panels');
    }
};
