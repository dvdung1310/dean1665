<?php

use App\Models\Competition;
use App\Services\CompetitionTableManager;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/** Phân công Ban giám khảo Vòng chung kết cho các cuộc thi đã tạo bảng. */
return new class extends Migration
{
    public function up(): void
    {
        $tables = app(CompetitionTableManager::class);
        foreach (Competition::all() as $competition) $tables->ensureFinalJudgeTable($competition);
    }

    public function down(): void
    {
        foreach (Competition::all() as $competition) {
            Schema::dropIfExists(($competition->table_prefix ?: 'competition_'.$competition->id.'_').'final_judge');
        }
    }
};
