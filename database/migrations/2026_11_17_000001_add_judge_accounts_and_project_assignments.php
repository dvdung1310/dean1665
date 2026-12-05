<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users','is_judge')) {
            Schema::table('users', fn (Blueprint $table) => $table->boolean('is_judge')->default(false)->index()->after('is_admin'));
        }

        if (!Schema::hasTable('competitions')) return;
        foreach (DB::table('competitions')->get(['id','table_prefix']) as $competition) {
            $prefix=$competition->table_prefix ?: 'competition_'.$competition->id.'_';
            $projects=$prefix.'projects'; $judges=$prefix.'judges'; $pivot=$prefix.'project_judge';
            if (!Schema::hasTable($projects) || !Schema::hasTable($judges) || Schema::hasTable($pivot)) continue;
            Schema::create($pivot, function (Blueprint $table) use ($projects,$judges) {
                $table->foreignId('project_id')->constrained($projects)->cascadeOnDelete();
                $table->foreignId('judge_id')->constrained($judges)->cascadeOnDelete();
                $table->timestamps();
                $table->primary(['project_id','judge_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('competitions')) {
            foreach (DB::table('competitions')->get(['id','table_prefix']) as $competition) {
                $prefix=$competition->table_prefix ?: 'competition_'.$competition->id.'_';
                Schema::dropIfExists($prefix.'project_judge');
            }
        }
        if (Schema::hasColumn('users','is_judge')) Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_judge'));
    }
};
