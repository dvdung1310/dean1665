<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Điểm cá nhân từng thành viên nhóm do từng giám khảo chấm ở Vòng chung kết (theo 05 tiêu chí Talent Pool). */
    public function up(): void
    {
        Schema::create('talent_member_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('member_id'); // id trong bảng competition_{id}_members
            $table->unsignedBigInteger('judge_id');  // id trong bảng competition_{id}_judges
            $table->json('scores');
            $table->decimal('total', 8, 2);
            $table->boolean('agree')->default(false); // giám khảo đồng ý đề xuất vào Talent Pool
            $table->timestamps();
            $table->unique(['competition_id', 'member_id', 'judge_id']);
            $table->index(['competition_id', 'project_id']);
        });
        Schema::table('talent_candidates', function (Blueprint $table) {
            $table->unsignedBigInteger('member_id')->nullable()->after('project_id');
        });
    }

    public function down(): void
    {
        Schema::table('talent_candidates', fn (Blueprint $table) => $table->dropColumn('member_id'));
        Schema::dropIfExists('talent_member_scores');
    }
};
