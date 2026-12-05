<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('competition_audiences', function (Blueprint $table) {
            $table->unsignedSmallInteger('project_limit')->nullable();
            $table->unsignedSmallInteger('extended_project_limit')->nullable();
        });
        Schema::table('competition_institutions', function (Blueprint $table) {
            $table->string('quota_group', 24)->default('school');
        });

        DB::table('competition_audiences')->whereIn('name', ['Khối GDĐH', 'Khối GDNN'])
            ->update(['project_limit' => 5]);
        DB::table('competition_audiences')->whereIn('name', ['Khối THCS', 'Khối THPT'])
            ->update(['project_limit' => 5, 'extended_project_limit' => 8]);
        DB::table('competition_institutions')->whereIn('name', [
            'Sở Giáo dục và Đào tạo Thành phố Hà Nội',
            'Sở Giáo dục và Đào tạo Thành phố Hồ Chí Minh',
        ])->update(['quota_group' => 'school_extended']);
    }

    public function down(): void
    {
        Schema::table('competition_audiences', fn (Blueprint $table) => $table->dropColumn(['project_limit', 'extended_project_limit']));
        Schema::table('competition_institutions', fn (Blueprint $table) => $table->dropColumn('quota_group'));
    }
};
