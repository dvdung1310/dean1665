<?php

namespace App\Services;

use App\Models\Competition;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class CompetitionTableManager
{
    public const TABLES = ['documents','scores','final_judge','project_judge','judge_round','judges','rounds','members','projects'];
    public const DEFAULT_ROUNDS = ['Vòng cơ sở','Vòng bán kết','Vòng chung kết'];

    public function provision(Competition $competition): void
    {
        $prefix = $this->prefix($competition->id);
        if (collect(self::TABLES)->contains(fn ($suffix) => Schema::hasTable($prefix.$suffix))) {
            throw new RuntimeException('Nhóm bảng dữ liệu của cuộc thi đã tồn tại.');
        }

        try {
            Schema::create($prefix.'projects', function (Blueprint $table) {
                $table->id(); $table->string('code')->unique(); $table->string('title');
                $table->unsignedBigInteger('category_id')->nullable()->index(); $table->unsignedBigInteger('audience_id')->nullable()->index();
                $table->unsignedBigInteger('current_round_id')->nullable()->index();
                $table->text('summary')->nullable(); $table->string('status')->default('draft')->index();
                $table->unsignedBigInteger('submitted_by')->nullable()->index(); $table->timestamp('submitted_at')->nullable()->index();
                $table->json('data')->nullable(); $table->timestamps();
            });
            Schema::create($prefix.'members', function (Blueprint $table) use ($prefix) {
                $table->id(); $table->foreignId('project_id')->constrained($prefix.'projects')->cascadeOnDelete();
                $table->string('name'); $table->string('email')->nullable()->index(); $table->string('phone',30)->nullable();
                $table->string('role')->nullable(); $table->json('data')->nullable(); $table->timestamps();
            });
            Schema::create($prefix.'rounds', function (Blueprint $table) {
                $table->id(); $table->string('name'); $table->unsignedInteger('sort_order')->default(0);
                $table->dateTime('starts_at')->nullable(); $table->dateTime('ends_at')->nullable(); $table->string('status')->default('draft')->index();
                $table->json('criteria')->nullable(); $table->json('settings')->nullable(); $table->timestamps();
            });
            Schema::create($prefix.'judges', function (Blueprint $table) {
                $table->id(); $table->unsignedBigInteger('user_id')->nullable()->index(); $table->string('name');
                $table->string('email')->nullable()->index(); $table->unsignedSmallInteger('year')->index();
                $table->boolean('is_active')->default(true)->index(); $table->json('data')->nullable(); $table->timestamps();
            });
            Schema::create($prefix.'judge_round', function (Blueprint $table) use ($prefix) {
                $table->foreignId('judge_id')->constrained($prefix.'judges')->cascadeOnDelete();
                $table->foreignId('round_id')->constrained($prefix.'rounds')->cascadeOnDelete();
                $table->primary(['judge_id','round_id']);
            });
            Schema::create($prefix.'project_judge', function (Blueprint $table) use ($prefix) {
                $table->foreignId('project_id')->constrained($prefix.'projects')->cascadeOnDelete();
                $table->foreignId('judge_id')->constrained($prefix.'judges')->cascadeOnDelete();
                $table->timestamps();
                $table->primary(['project_id','judge_id']);
            });
            $this->createFinalJudgeTable($prefix);
            Schema::create($prefix.'scores', function (Blueprint $table) use ($prefix) {
                $table->id(); $table->foreignId('project_id')->constrained($prefix.'projects')->cascadeOnDelete();
                $table->foreignId('round_id')->constrained($prefix.'rounds')->cascadeOnDelete();
                $table->foreignId('judge_id')->constrained($prefix.'judges')->cascadeOnDelete();
                $table->json('criteria_scores')->nullable(); $table->decimal('total_score',8,2)->nullable();
                $table->text('comments')->nullable(); $table->timestamp('submitted_at')->nullable(); $table->timestamps();
                $table->unique(['project_id','round_id','judge_id']); $table->index(['round_id','total_score']);
            });
            Schema::create($prefix.'documents', function (Blueprint $table) use ($prefix) {
                $table->id(); $table->foreignId('project_id')->constrained($prefix.'projects')->cascadeOnDelete();
                $table->string('name'); $table->string('path'); $table->string('disk')->default('public');
                $table->string('mime_type')->nullable(); $table->unsignedBigInteger('size')->default(0); $table->timestamps();
                $table->index(['project_id','mime_type']);
            });
            $this->ensureDefaultRounds($prefix.'rounds');
        } catch (\Throwable $exception) {
            $this->dropByPrefix($prefix);
            throw $exception;
        }

        $competition->forceFill(['table_prefix'=>$prefix,'tables_provisioned_at'=>now()])->save();
    }

    /** Bảng phân công Ban giám khảo chấm Vòng chung kết (tách riêng với phân công chấm bán kết). */
    public function ensureFinalJudgeTable(Competition $competition): void
    {
        $prefix = $competition->table_prefix ?: $this->prefix($competition->id);
        if (Schema::hasTable($prefix.'projects') && !Schema::hasTable($prefix.'final_judge')) $this->createFinalJudgeTable($prefix);
    }

    private function createFinalJudgeTable(string $prefix): void
    {
        Schema::create($prefix.'final_judge', function (Blueprint $table) use ($prefix) {
            $table->foreignId('project_id')->constrained($prefix.'projects')->cascadeOnDelete();
            $table->foreignId('judge_id')->constrained($prefix.'judges')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['project_id','judge_id']);
        });
    }

    public function drop(Competition $competition): void
    {
        $this->dropByPrefix($competition->table_prefix ?: $this->prefix($competition->id));
    }

    public function table(Competition $competition, string $suffix): string
    {
        if (!in_array($suffix,self::TABLES,true)) throw new RuntimeException('Tên bảng cuộc thi không hợp lệ.');
        return ($competition->table_prefix ?: $this->prefix($competition->id)).$suffix;
    }

    private function dropByPrefix(string $prefix): void
    {
        $this->assertPrefix($prefix);
        Schema::disableForeignKeyConstraints();
        try { foreach (self::TABLES as $suffix) Schema::dropIfExists($prefix.$suffix); }
        finally { Schema::enableForeignKeyConstraints(); }
    }

    private function prefix(int $id): string { return 'competition_'.$id.'_'; }
    public function ensureDefaultRounds(string $table): void
    {
        $now=now();
        foreach(self::DEFAULT_ROUNDS as $index=>$name){
            if (DB::table($table)->where('name',$name)->exists()) continue;
            DB::table($table)->insert([
                'name'=>$name,
                'sort_order'=>($index+1)*10,
                'status'=>'draft',
                'criteria'=>json_encode([],JSON_UNESCAPED_UNICODE),
                'settings'=>json_encode([],JSON_UNESCAPED_UNICODE),
                'created_at'=>$now,
                'updated_at'=>$now,
            ]);
        }
    }
    private function assertPrefix(string $prefix): void
    {
        if (!preg_match('/^competition_[1-9][0-9]*_$/',$prefix)) throw new RuntimeException('Tiền tố bảng cuộc thi không hợp lệ.');
    }
}
