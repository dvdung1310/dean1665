<?php

namespace Tests\Feature;

use App\Models\{Competition, ProjectReview, Role, User};
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_limited_account_without_dashboard_permission_is_redirected_instead_of_forbidden(): void
    {
        $newsEditor = User::factory()->create();
        $newsEditor->roles()->attach(Role::create(['name' => 'Biên tập tin', 'slug' => 'bien-tap-tin', 'permissions' => ['news.view']]));
        $this->actingAs($newsEditor)->get(route('admin.dashboard'))->assertRedirect(route('admin.posts.index'));

        $competition = Competition::create(['name' => 'SVS chấm', 'slug' => 'svs-cham', 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addMonth()]);
        $scorer = User::factory()->create();
        $scorer->roles()->attach(Role::create(['name' => 'Tổng hợp điểm', 'slug' => 'tong-hop-diem', 'permissions' => ['competition.'.$competition->id.'.scoring']]));
        $this->actingAs($scorer)->get(route('admin.dashboard'))->assertRedirect(route('admin.competitions.index'));
        $this->get(route('admin.competitions.index'))->assertOk();

        $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('admin.dashboard'))->assertOk();
    }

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

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Tổng quan các cuộc thi')->assertSee('SVS 2027')->assertSee('100%')->assertSee('82,50')->assertSee('Dự án dashboard')
            ->assertSee('Tổng quan website')->assertSee('Hồ sơ nộp 30 ngày qua')->assertSee('Hành trình hồ sơ')->assertSee('Kết quả thẩm định')
            ->assertSee('Tiến độ chấm thi')->assertSee('Tin tức & Sự kiện')->assertSee('Liên hệ chưa đọc');
        $this->assertSame(1, $this->get(route('admin.dashboard'))->viewData('daily')->last()->count); // hồ sơ nộp hôm nay

        // Kết quả thẩm định của dự án đã xóa không được tính vào tổng quan.
        foreach ([$project, $project + 100] as $id) {
            ProjectReview::create(['competition_id' => $competition->id, 'project_id' => $id])->forceFill(['decision' => 'valid'])->save();
        }
        $summary = $this->get(route('admin.dashboard'))->viewData('summary');
        $this->assertSame([1, 1, 0], [$summary->valid, $summary->reviewed, $summary->pending_review]);
    }
}
