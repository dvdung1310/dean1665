<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    /** Phân biệt giám khảo "không chọn" (selected = 0) với "chưa chọn" (chưa có dòng nào). */
    public function up(): void
    {
        Schema::table('talent_project_picks', fn (Blueprint $table) => $table->boolean('selected')->default(true)->after('judge_id'));
    }

    public function down(): void
    {
        DB::table('talent_project_picks')->where('selected', false)->delete();
        Schema::table('talent_project_picks', fn (Blueprint $table) => $table->dropColumn('selected'));
    }
};
