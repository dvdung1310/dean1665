<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Đề xuất chuyển suất Chung kết giữa các lĩnh vực trong cùng khối (THCS, THPT): Hội đồng/Ban Giám khảo đề xuất, Ban Tổ chức duyệt. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slot_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('audience_id');
            $table->unsignedBigInteger('from_category_id');
            $table->unsignedBigInteger('to_category_id');
            $table->unsignedSmallInteger('slots');
            $table->text('reason');
            $table->text('basis'); // căn cứ: nguyên tắc chuyển suất đã công bố trước khi chấm
            $table->foreignId('judge_panel_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected | cancelled
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->json('slots_before')->nullable(); // suất theo lĩnh vực của khối trước/sau khi áp dụng
            $table->json('slots_after')->nullable();
            $table->timestamps();
            $table->index(['competition_id', 'audience_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slot_transfers');
    }
};
