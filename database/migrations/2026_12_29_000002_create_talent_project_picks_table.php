<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    /** Dự án Chung kết do từng giám khảo được phân công chọn vào Talent Pool (thay cho lựa chọn của Ban Tổ chức). */
    public function up(): void
    {
        Schema::create('talent_project_picks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('judge_id'); // id trong bảng competition_{id}_judges
            $table->timestamps();
            $table->unique(['competition_id', 'project_id', 'judge_id']);
        });

        // Giám khảo đã chấm cá nhân thành viên từ trước thì coi như đã chọn dự án đó.
        foreach (DB::table('talent_member_scores')->distinct()->get(['competition_id', 'project_id', 'judge_id']) as $row) {
            DB::table('talent_project_picks')->insert((array) $row + ['created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('talent_project_picks');
    }
};
