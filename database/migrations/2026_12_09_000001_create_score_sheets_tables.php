<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Phiếu chấm: lưu nháp, nộp (khóa), mở lại có lý do và nhật ký. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('score_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('round_id');
            $table->unsignedBigInteger('judge_id'); // id trong bảng competition_{id}_judges
            $table->string('status', 20)->default('draft'); // draft | submitted
            $table->json('criteria_scores')->nullable();
            $table->text('comments')->nullable();
            $table->timestamp('saved_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->unique(['competition_id', 'project_id', 'round_id', 'judge_id'], 'score_sheets_unique');
        });
        Schema::create('score_sheet_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('score_sheet_id')->constrained()->cascadeOnDelete();
            $table->string('action', 30); // draft_saved | submitted | reopened | admin_updated
            $table->text('reason')->nullable();
            $table->decimal('total_score', 8, 2)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('score_sheet_events');
        Schema::dropIfExists('score_sheets');
    }
};
