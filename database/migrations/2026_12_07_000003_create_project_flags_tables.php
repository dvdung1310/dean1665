<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('project_id')->index();
            $table->string('type', 40)->index();
            // "auto" cho cờ do hệ thống phát hiện (một cờ mỗi loại mỗi dự án); mã ngẫu nhiên cho cờ ban tổ chức tự thêm.
            $table->string('signature', 64)->default('auto');
            $table->text('reason');
            $table->json('details')->nullable();
            $table->string('details_hash', 64)->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->boolean('auto')->default(true);
            $table->boolean('still_detected')->default(true);
            $table->timestamp('detected_at')->nullable();
            $table->timestamp('last_detected_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['competition_id', 'project_id', 'type', 'signature']);
        });

        Schema::create('project_flag_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_flag_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_flag_events');
        Schema::dropIfExists('project_flags');
    }
};
