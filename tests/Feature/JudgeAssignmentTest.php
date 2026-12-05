<?php

namespace Tests\Feature;

use App\Models\{Competition, CompetitionAudience, User};
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JudgeAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_judge_can_update_only_their_own_account(): void
    {
        $judge = User::factory()->create(['is_judge' => true, 'password' => 'current-password']);
        $other = User::factory()->create(['is_judge' => true]);
        $competition = Competition::create([
            'name' => 'Cuộc thi hồ sơ', 'slug' => 'cuoc-thi-ho-so', 'is_active' => true,
            'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addDay(),
        ]);
        $tables = app(CompetitionTableManager::class);
        $tables->provision($competition);
        $assignments = $tables->table($competition, 'judges');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->post(route('admin.competitions.judges.store', $competition), ['user_id' => $judge->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($judge)->get(route('judge.competition.projects', $competition))
            ->assertOk()->assertSee('Tài khoản của tôi');
        $this->get(route('judge.profile.edit'))->assertOk()->assertSee($judge->email);
        $url = route('judge.profile.update');
        $fields = ['name' => 'Giám khảo cập nhật', 'email' => 'updated@example.com'];
        $this->put($url, $fields)->assertSessionHasErrors('current_password');
        $this->put($url, $fields + [
            'current_password' => 'current-password', 'password' => 'New-Judge-Pass42!',
            'password_confirmation' => 'New-Judge-Pass42!', 'id' => $other->id, 'is_admin' => true,
        ])->assertSessionHasNoErrors()->assertRedirect(route('judge.profile.edit'));
        $judge->refresh();
        $this->assertSame($fields['email'], $judge->email);
        $this->assertTrue(Hash::check('New-Judge-Pass42!', $judge->password));
        $this->assertFalse($judge->is_admin);
        $this->assertDatabaseHas($assignments, $fields + ['user_id' => $judge->id]);
        $this->assertSame($other->email, $other->fresh()->email);
    }

    public function test_judges_and_projects_have_many_to_many_assignments(): void
    {
        $admin=User::factory()->create(['is_admin'=>true]);
        $judgeA=User::factory()->create(['name'=>'Cán bộ A','is_judge'=>true]);
        $judgeB=User::factory()->create(['name'=>'Cán bộ B','is_judge'=>true]);
        $competition=Competition::create(['name'=>'Cuộc thi 2027','slug'=>'cuoc-thi-2027','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addMonth(),'is_active'=>true]);
        $tables=app(CompetitionTableManager::class);$tables->provision($competition);
        $projects=$tables->table($competition,'projects');
        $first=DB::table($projects)->insertGetId(['code'=>'DA-01','title'=>'Dự án 1','status'=>'submitted','created_at'=>now(),'updated_at'=>now()]);
        $second=DB::table($projects)->insertGetId(['code'=>'DA-02','title'=>'Dự án 2','status'=>'submitted','created_at'=>now(),'updated_at'=>now()]);

        $this->actingAs($admin)->post(route('admin.competitions.judges.store',$competition),['user_id'=>$judgeA->id])->assertSessionHasNoErrors();
        $this->post(route('admin.competitions.judges.store',$competition),['user_id'=>$judgeB->id])->assertSessionHasNoErrors();
        $judges=DB::table($tables->table($competition,'judges'))->orderBy('id')->get();
        $this->put(route('admin.competitions.judges.assign',[$competition,$judges[0]->id]),['project_ids'=>[$first,$second]])->assertSessionHasNoErrors();
        $this->put(route('admin.competitions.judges.assign',[$competition,$judges[1]->id]),['project_ids'=>[$first]])->assertSessionHasNoErrors();

        $pivot=$tables->table($competition,'project_judge');
        $this->assertSame(2,DB::table($pivot)->where('judge_id',$judges[0]->id)->count());
        $this->assertSame(2,DB::table($pivot)->where('project_id',$first)->count());
        $this->actingAs($judgeA)->get(route('judge.projects'))->assertOk()->assertSee('Dự án 1')->assertSee('Dự án 2');
        $this->get(route('judge.competition.projects',$competition))->assertOk()->assertSee('Cuộc thi 2027')->assertSee('Dự án 1');
    }

    public function test_judge_uses_the_separate_public_login(): void
    {
        $judge=User::factory()->create(['email'=>'dung@gmai.com','password'=>Hash::make('123456'),'is_judge'=>true,'is_admin'=>false]);
        $competition=Competition::create(['name'=>'Cổng chấm riêng','slug'=>'cong-cham-rieng','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addMonth(),'is_active'=>true]);
        $this->get(route('judge.entry'))->assertRedirect(route('judge.login'));
        $this->get(route('judge.competition.entry',$competition))->assertRedirect(route('judge.login'));
        $this->post('/dang-nhap',['email'=>$judge->email,'password'=>'123456'])->assertSessionHasErrors('email');
        $this->assertGuest();
        \Illuminate\Support\Facades\Mail::fake();
        $this->post(route('judge.login'), ['email' => $judge->email, 'password' => '123456'])
            ->assertRedirect(route('judge.competition.entry', $competition));
        \Illuminate\Support\Facades\Mail::assertNothingSent();
        $this->assertAuthenticatedAs($judge);
        $this->get(route('judge.entry'))->assertRedirect(route('judge.projects'));
        $this->get(route('judge.competition.entry',$competition))->assertRedirect(route('judge.competition.projects',$competition));
    }

    public function test_judge_session_shows_admin_access_guidance_even_for_a_dual_role_account(): void
    {
        $judge = User::factory()->create(['is_judge' => true, 'is_admin' => true, 'password' => '123456']);
        $this->post(route('judge.login'), ['email' => $judge->email, 'password' => '123456'])
            ->assertRedirect(route('judge.projects'));

        $this->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertSee('Bạn đang đăng nhập ở cổng chấm thi')
            ->assertSee('Đăng xuất')
            ->assertSee(route('judge.projects'));

        $this->getJson(route('admin.dashboard'))->assertForbidden();
        $this->assertAuthenticatedAs($judge);
    }

    public function test_admin_can_bulk_assign_selected_judges_to_selected_projects(): void
    {
        $admin=User::factory()->create(['is_admin'=>true]);
        $judgeA=User::factory()->create(['name'=>'Cán bộ A','is_judge'=>true]);
        $judgeB=User::factory()->create(['name'=>'Cán bộ B','is_judge'=>true]);
        $competition=Competition::create(['name'=>'Cuộc thi 2027','slug'=>'bulk-2027','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addMonth(),'is_active'=>true]);
        $tables=app(CompetitionTableManager::class);$tables->provision($competition);$projects=$tables->table($competition,'projects');
        $first=DB::table($projects)->insertGetId(['code'=>'DA-01','title'=>'Dự án 1','status'=>'submitted','created_at'=>now(),'updated_at'=>now()]);
        $second=DB::table($projects)->insertGetId(['code'=>'DA-02','title'=>'Dự án 2','status'=>'submitted','created_at'=>now(),'updated_at'=>now()]);
        $this->actingAs($admin)->post(route('admin.competitions.judges.store',$competition),['user_id'=>$judgeA->id]);
        $this->post(route('admin.competitions.judges.store',$competition),['user_id'=>$judgeB->id]);
        $judgeIds=DB::table($tables->table($competition,'judges'))->pluck('id')->all();

        $this->post(route('admin.competitions.judges.bulk-assign',$competition),['project_ids'=>[$first,$second],'judge_ids'=>$judgeIds])->assertSessionHasNoErrors();
        $this->assertSame(4,DB::table($tables->table($competition,'project_judge'))->count());
        $this->get(route('admin.competitions.judges.index',$competition))->assertOk()->assertSee('Đã chọn')->assertSee('Tìm tên cán bộ');
    }

    public function test_admin_can_see_which_competitions_each_judge_scores(): void
    {
        $admin=User::factory()->create(['is_admin'=>true]);$judge=User::factory()->create(['name'=>'Nguyễn Văn Giám Khảo','email'=>'judge@example.com','is_judge'=>true]);
        $competition=Competition::create(['name'=>'Cuộc thi Sáng tạo 2027','slug'=>'scoring-2027','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addMonth(),'is_active'=>true]);
        $tables=app(CompetitionTableManager::class);$tables->provision($competition);$project=DB::table($tables->table($competition,'projects'))->insertGetId(['code'=>'DA-01','title'=>'Dự án 1','status'=>'submitted','created_at'=>now(),'updated_at'=>now()]);
        $this->actingAs($admin)->post(route('admin.competitions.judges.store',$competition),['user_id'=>$judge->id]);$judgeId=DB::table($tables->table($competition,'judges'))->value('id');
        $this->post(route('admin.competitions.judges.bulk-assign',$competition),['project_ids'=>[$project],'judge_ids'=>[$judgeId]]);

        $this->get(route('admin.competitions.scoring.index',$competition))->assertOk()->assertSee('Dự án 1')->assertSee('Nguyễn Văn Giám Khảo');
        $this->get(route('admin.competitions.scoring.show',[$competition,$project]))->assertOk()->assertSee('Nguyễn Văn Giám Khảo');
    }

    public function test_judge_scores_by_criterion_and_admin_sees_the_breakdown(): void
    {
        $admin=User::factory()->create(['is_admin'=>true]);$judge=User::factory()->create(['name'=>'Giám khảo Tiêu chí','is_judge'=>true]);
        $competition=Competition::create(['name'=>'Cuộc thi Tiêu chí','slug'=>'criteria-score','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addMonth(),'is_active'=>true]);$audience=CompetitionAudience::create(['competition_id'=>$competition->id,'name'=>'Sinh viên']);
        $tables=app(CompetitionTableManager::class);$tables->provision($competition);$criterionId='11111111-1111-4111-8111-111111111111';
        $round=DB::table($tables->table($competition,'rounds'))->where('name','Vòng bán kết')->value('id');
        DB::table($tables->table($competition,'rounds'))->where('id',$round)->update(['criteria'=>json_encode([['id'=>$criterionId,'audience_id'=>$audience->id,'parent_id'=>null,'name'=>'Tính sáng tạo','max_score'=>10,'sort_order'=>1]])]);
        $project=DB::table($tables->table($competition,'projects'))->insertGetId(['code'=>'DA-TC','title'=>'Dự án tiêu chí','audience_id'=>$audience->id,'status'=>'submitted','created_at'=>now(),'updated_at'=>now()]);
        $this->actingAs($admin)->post(route('admin.competitions.judges.store',$competition),['user_id'=>$judge->id]);$judgeId=DB::table($tables->table($competition,'judges'))->value('id');$this->post(route('admin.competitions.judges.bulk-assign',$competition),['project_ids'=>[$project],'judge_ids'=>[$judgeId]]);
        $this->actingAs($judge)->post(route('judge.score',[$competition,$project]),['round_id'=>$round,'criteria_scores'=>[$criterionId=>8],'comments'=>'Ý tưởng tốt'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->get(route('admin.competitions.scoring.show',[$competition,$project]))->assertOk()->assertSee('Tính sáng tạo')->assertSee('8,00')->assertSee('Ý tưởng tốt');

        Storage::fake('public');
        $path = "competitions/{$competition->id}/projects/{$project}/hoso.pdf";
        Storage::disk('public')->put($path, "%PDF-1.4\n%%EOF");
        DB::table($tables->table($competition, 'projects'))->where('id', $project)->update([
            'data' => json_encode(['idea' => 'Tiết kiệm năng lượng', 'officer' => ['email' => 'private@example.com']]),
        ]);
        DB::table($tables->table($competition, 'documents'))->insert([
            ['project_id' => $project, 'name' => 'hoso.pdf', 'path' => $path, 'disk' => 'public'],
            ['project_id' => $project, 'name' => 'link.pdf', 'path' => 'https://example.com/file.pdf', 'disk' => 'external'],
        ]);
        Http::preventStrayRequests();
        Http::fake(['api.openai.com/*' => Http::response([
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => 'Minh chứng nằm trong Tệp 1.']]]],
        ])]);
        $url = route('judge.analyze', [$competition, $project]);
        $otherJudge = User::factory()->create(['is_judge' => true]);
        config(['services.openai.key' => 'test-key']);
        $this->actingAs($otherJudge)->postJson($url)->assertForbidden();
        $this->actingAs($judge)->get(route('judge.show', [$competition, $project]))
            ->assertOk()->assertSee('Tóm tắt hồ sơ')->assertSee('Xem minh chứng');
        $this->postJson($url, ['round_id' => $round, 'criterion_id' => 'invalid'])->assertNotFound();
        Http::assertNothingSent();
        $this->postJson($url)->assertOk()
            ->assertJsonPath('analysis', 'Minh chứng nằm trong Tệp 1.')
            ->assertJsonPath('sources.0.included', true)
            ->assertJsonPath('sources.1.included', false);
        $this->postJson($url, ['round_id' => $round, 'criterion_id' => $criterionId])->assertOk();
        Http::assertSent(fn ($request) => $request['store'] === false
            && str_contains($request['input'][0]['content'][0]['text'], 'Tính sáng tạo')
            && !str_contains($request['input'][0]['content'][0]['text'], 'private@example.com')
            && $request['input'][0]['content'][2]['type'] === 'input_file');
        $this->assertDatabaseHas($tables->table($competition, 'scores'), ['project_id' => $project, 'total_score' => 8]);
    }
}
