<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    /** Dự án Chung kết được chọn vào Talent Pool: chỉ các dự án này mới chấm cá nhân thành viên. */
    public function up(): void
    {
        Schema::table('competition_results', function (Blueprint $table) {
            $table->boolean('talent_pool')->default(false);
        });

        // Dự án đã có phiếu chấm cá nhân hoặc thí sinh đề xuất từ trước thì coi như đã được chọn.
        foreach (['talent_member_scores', 'talent_candidates'] as $source) {
            foreach (DB::table($source)->distinct()->get(['competition_id', 'project_id']) as $row) {
                $key = ['competition_id' => $row->competition_id, 'project_id' => $row->project_id];
                $values = ['talent_pool' => true, 'updated_at' => now()];
                if (! DB::table('competition_results')->where($key)->exists()) $values['created_at'] = now();
                DB::table('competition_results')->updateOrInsert($key, $values);
            }
        }
    }

    public function down(): void
    {
        Schema::table('competition_results', fn (Blueprint $table) => $table->dropColumn('talent_pool'));
    }
};
