<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tổ chấm thi phụ trách theo đối tượng dự thi (khối) bên cạnh lĩnh vực. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('judge_panels', function (Blueprint $table) {
            $table->json('audience_ids')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('judge_panels', fn (Blueprint $table) => $table->dropColumn('audience_ids'));
    }
};
