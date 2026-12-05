<?php

namespace Tests\Feature;

use App\Models\{Competition, User};
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_summarizes_each_competition_and_semifinal_scoring_progress(): void
    {
        $admin=User::factory()->create(['is_admin'=>true]);
        $competition=Competition::create(['name'=>'SVS 2027','slug'=>'svs-2027','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addMonth(),'is_active'=>true]);
        $tables=app(CompetitionTableManager::class);
        $tables->provision($competition);
        $round=DB::table($tables->table($competition,'rounds'))->where('name','Vòng bán kết')->value('id');
        $project=DB::table($tables->table($competition,'projects'))->insertGetId(['code'=>'DA-01','title'=>'Dự án dashboard','current_round_id'=>$round,'status'=>'submitted','submitted_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        $judge=DB::table($tables->table($competition,'judges'))->insertGetId(['name'=>'Giám khảo A','year'=>2027,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
        DB::table($tables->table($competition,'project_judge'))->insert(['project_id'=>$project,'judge_id'=>$judge,'created_at'=>now(),'updated_at'=>now()]);
        DB::table($tables->table($competition,'scores'))->insert(['project_id'=>$project,'round_id'=>$round,'judge_id'=>$judge,'total_score'=>82.5,'created_at'=>now(),'updated_at'=>now()]);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Tổng quan các cuộc thi')->assertSee('SVS 2027')->assertSee('100%')->assertSee('82,50')->assertSee('Dự án dashboard');
    }
}
