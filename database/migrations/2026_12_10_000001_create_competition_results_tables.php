<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Xét chọn Chung kết, xét giải, Talent Pool và đơn vị công tác của giám khảo (phục vụ các báo cáo 03–11). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('work_unit')->nullable());
        Schema::table('competitions', fn (Blueprint $table) => $table->json('result_settings')->nullable());

        // Mỗi dự án chỉ có một dòng kết quả: một quyết định vào Chung kết và tối đa một giải (không chi trùng).
        Schema::create('competition_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('project_id');
            $table->string('final_status', 20)->nullable(); // proposed | approved | rejected
            $table->text('final_note')->nullable();
            $table->foreignId('final_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('final_approved_at')->nullable();
            $table->string('award_level', 20)->nullable(); // first | second | third | encouragement
            $table->string('award_form')->nullable();
            $table->unsignedBigInteger('award_amount')->nullable(); // trống = theo cấu hình
            $table->string('award_source', 20)->nullable(); // state | sponsor, trống = chưa xác nhận
            $table->string('award_status', 20)->nullable(); // proposed | approved
            $table->foreignId('award_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('award_approved_at')->nullable();
            $table->timestamps();
            $table->unique(['competition_id', 'project_id']);
        });

        // Lưu họ tên thay cho id thành viên vì danh sách thành viên được ghi lại mỗi lần sửa hồ sơ.
        Schema::create('talent_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('project_id');
            $table->string('name');
            $table->string('school')->nullable();
            $table->string('role')->nullable();
            $table->text('evidence')->nullable();
            $table->json('scores')->nullable();
            $table->unsignedSmallInteger('votes_for')->nullable();
            $table->unsignedSmallInteger('votes_total')->nullable();
            $table->text('comments')->nullable();
            $table->string('status', 20)->default('proposed'); // proposed | approved | rejected
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['competition_id', 'project_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('talent_candidates');
        Schema::dropIfExists('competition_results');
        Schema::table('competitions', fn (Blueprint $table) => $table->dropColumn('result_settings'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('work_unit'));
    }
};
