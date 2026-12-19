<?php

use App\Http\Controllers\Admin\CompetitionResultController;
use App\Models\{Competition, CompetitionResult};
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /** Dự án đã duyệt vào Chung kết trước khi có đồng bộ: chuyển vòng thi hiện tại sang Vòng chung kết. */
    public function up(): void
    {
        CompetitionResult::where('final_status', 'approved')->get()->groupBy('competition_id')->each(function ($results, $competitionId) {
            $competition = Competition::find($competitionId);
            if (!$competition) return;
            foreach ($results as $result) {
                try {
                    CompetitionResultController::syncRound($competition, (int) $result->project_id, true);
                } catch (\Throwable) {
                    // Cuộc thi chưa có bảng dữ liệu riêng: bỏ qua.
                }
            }
        });
    }

    public function down(): void {}
};
