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
        $first=DB::table($projects)->insertGetId(['code'=>'DA-01','title'=>'Dự án 1','status'=>'submitted','current_round_id'=>DB::table($tables->table($competition,'rounds'))->where('name','Vòng bán kết')->value('id'),'created_at'=>now(),'updated_at'=>now()]);
        $second=DB::table($projects)->insertGetId(['code'=>'DA-02','title'=>'Dự án 2','status'=>'submitted','current_round_id'=>DB::table($tables->table($competition,'rounds'))->where('name','Vòng bán kết')->value('id'),'created_at'=>now(),'updated_at'=>now()]);
        $this->markProjectsValid($competition,$first,$second);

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
        $first=DB::table($projects)->insertGetId(['code'=>'DA-01','title'=>'Dự án 1','status'=>'submitted','current_round_id'=>DB::table($tables->table($competition,'rounds'))->where('name','Vòng bán kết')->value('id'),'created_at'=>now(),'updated_at'=>now()]);
        $second=DB::table($projects)->insertGetId(['code'=>'DA-02','title'=>'Dự án 2','status'=>'submitted','current_round_id'=>DB::table($tables->table($competition,'rounds'))->where('name','Vòng bán kết')->value('id'),'created_at'=>now(),'updated_at'=>now()]);
        $this->markProjectsValid($competition,$first,$second);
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
        $tables=app(CompetitionTableManager::class);$tables->provision($competition);$project=DB::table($tables->table($competition,'projects'))->insertGetId(['code'=>'DA-01','title'=>'Dự án 1','status'=>'submitted','current_round_id'=>DB::table($tables->table($competition,'rounds'))->where('name','Vòng bán kết')->value('id'),'created_at'=>now(),'updated_at'=>now()]);
        $this->markProjectsValid($competition,$project);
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
        $project=DB::table($tables->table($competition,'projects'))->insertGetId(['code'=>'DA-TC','title'=>'Dự án tiêu chí','audience_id'=>$audience->id,'status'=>'submitted','current_round_id'=>DB::table($tables->table($competition,'rounds'))->where('name','Vòng bán kết')->value('id'),'created_at'=>now(),'updated_at'=>now()]);
        $this->markProjectsValid($competition,$project);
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

    public function test_semifinal_and_final_assignments_are_separate_and_only_list_valid_projects_of_that_round(): void
    {
        $admin=User::factory()->create(['is_admin'=>true]);
        $judgeUser=User::factory()->create(['name'=>'Giám khảo BGK','is_judge'=>true]);
        $competition=Competition::create(['name'=>'Cuộc thi hai vòng','slug'=>'cuoc-thi-hai-vong','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addMonth(),'is_active'=>true]);
        $tables=app(CompetitionTableManager::class);$tables->provision($competition);
        $rounds=DB::table($tables->table($competition,'rounds'))->pluck('id','name');
        $projects=$tables->table($competition,'projects');
        $make=fn($code,$round)=>DB::table($projects)->insertGetId(['code'=>$code,'title'=>"Dự án $code",'status'=>'reviewed','current_round_id'=>$rounds[$round],'created_at'=>now(),'updated_at'=>now()]);
        $semi=$make('DA-BK','Vòng bán kết');$final=$make('DA-CK','Vòng chung kết');$base=$make('DA-CS','Vòng cơ sở');$invalidFinal=$make('DA-XX','Vòng chung kết');
        $this->markProjectsValid($competition,$semi,$final,$base);
        $this->actingAs($admin)->post(route('admin.competitions.judges.store',$competition),['user_id'=>$judgeUser->id])->assertSessionHasNoErrors();
        $judge=(int)DB::table($tables->table($competition,'judges'))->value('id');
        $index=route('admin.competitions.judges.index',$competition);

        $this->get($index)->assertOk()->assertSee('Phân công chấm bán kết')->assertSee('Phân công BGK chấm chung kết')
            ->assertSee('DA-BK')->assertDontSee('DA-CK')->assertDontSee('DA-CS')->assertDontSee('DA-XX');
        $this->get($index.'?vong=chung-ket')->assertOk()->assertSee('DA-CK')->assertDontSee('DA-XX')->assertDontSee('DA-BK')->assertDontSee('DA-CS');

        // Không phân công chéo vòng, không phân công hồ sơ chưa Hợp lệ.
        $bulk=route('admin.competitions.judges.bulk-assign',$competition);
        $this->post($bulk,['vong'=>'chung-ket','project_ids'=>[$semi],'judge_ids'=>[$judge]])->assertSessionHasErrors('project_ids');
        $this->post($bulk,['vong'=>'chung-ket','project_ids'=>[$invalidFinal],'judge_ids'=>[$judge]])->assertSessionHasErrors('project_ids');
        $this->post($bulk,['project_ids'=>[$final],'judge_ids'=>[$judge]])->assertSessionHasErrors('project_ids');

        $this->post($bulk,['vong'=>'ban-ket','project_ids'=>[$semi],'judge_ids'=>[$judge]])->assertSessionHasNoErrors()->assertRedirect($index.'?vong=ban-ket');
        $this->post($bulk,['vong'=>'chung-ket','project_ids'=>[$final],'judge_ids'=>[$judge]])->assertSessionHasNoErrors()->assertRedirect($index.'?vong=chung-ket');
        $this->assertSame([$semi],DB::table($tables->table($competition,'project_judge'))->pluck('project_id')->map(fn($id)=>(int)$id)->all());
        $this->assertSame([$final],DB::table($tables->table($competition,'final_judge'))->pluck('project_id')->map(fn($id)=>(int)$id)->all());

        // Cập nhật phân công chung kết của một cán bộ không đụng tới bán kết.
        $this->put(route('admin.competitions.judges.assign',[$competition,$judge]),['vong'=>'chung-ket','project_ids'=>[]])->assertSessionHasNoErrors();
        $this->assertSame(0,DB::table($tables->table($competition,'final_judge'))->count());
        $this->assertSame(1,DB::table($tables->table($competition,'project_judge'))->count());
    }

    public function test_admin_can_unassign_judges_but_keeps_pairs_that_already_have_scores(): void
    {
        $admin=User::factory()->create(['is_admin'=>true]);
        $competition=Competition::create(['name'=>'Cuộc thi gỡ phân công','slug'=>'cuoc-thi-go-phan-cong','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addMonth(),'is_active'=>true]);
        $tables=app(CompetitionTableManager::class);$tables->provision($competition);
        $rounds=DB::table($tables->table($competition,'rounds'))->pluck('id','name');$semifinal=(int)$rounds['Vòng bán kết'];
        $projects=$tables->table($competition,'projects');$pivot=$tables->table($competition,'project_judge');
        $make=fn($code,$round)=>DB::table($projects)->insertGetId(['code'=>$code,'title'=>"Dự án $code",'status'=>'reviewed','current_round_id'=>$rounds[$round],'created_at'=>now(),'updated_at'=>now()]);
        $p1=$make('DA-01','Vòng bán kết');$p2=$make('DA-02','Vòng bán kết');$moved=$make('DA-03','Vòng chung kết');
        $this->markProjectsValid($competition,$p1,$p2,$moved);
        $judges=collect(['Giám khảo Một','Giám khảo Hai'])->map(function($name)use($competition,$admin){$user=User::factory()->create(['name'=>$name,'is_judge'=>true]);$this->actingAs($admin)->post(route('admin.competitions.judges.store',$competition),['user_id'=>$user->id]);return $user;});
        [$j1,$j2]=DB::table($tables->table($competition,'judges'))->orderBy('id')->pluck('id')->map(fn($id)=>(int)$id)->all();
        foreach([[$p1,$j1],[$p1,$j2],[$p2,$j1],[$p2,$j2],[$moved,$j1]] as [$project,$judge])DB::table($pivot)->insert(['project_id'=>$project,'judge_id'=>$judge,'created_at'=>now(),'updated_at'=>now()]);
        // Giám khảo Một đã nộp điểm DA-01; Giám khảo Hai có phiếu nháp DA-02.
        DB::table($tables->table($competition,'scores'))->insert(['project_id'=>$p1,'round_id'=>$semifinal,'judge_id'=>$j1,'total_score'=>70,'created_at'=>now(),'updated_at'=>now()]);
        \App\Models\ScoreSheet::create(['competition_id'=>$competition->id,'project_id'=>$p2,'round_id'=>$semifinal,'judge_id'=>$j2,'status'=>'draft','criteria_scores'=>[]]);

        $index=route('admin.competitions.judges.index',$competition);
        $this->actingAs($admin)->get($index)->assertOk()->assertSee('Gỡ phân công')->assertSee('data-unassign', false)
            ->assertSee('title="Đã nộp điểm, không gỡ được"', false);

        $unassign=route('admin.competitions.judges.unassign',$competition);
        $this->delete($unassign,['vong'=>'ban-ket','project_ids'=>[$p1,$p2],'judge_ids'=>[$j1,$j2]])->assertRedirect($index.'?vong=ban-ket')
            ->assertSessionHas('success',fn($message)=>str_contains($message,'Đã gỡ 3 lượt')&&str_contains($message,'Giữ lại 1 lượt'));
        $this->assertSame([[$p1,$j1],[$moved,$j1]],DB::table($pivot)->orderBy('project_id')->get()->map(fn($row)=>[(int)$row->project_id,(int)$row->judge_id])->all());
        $this->assertSame(0,\App\Models\ScoreSheet::where('status','draft')->count()); // phiếu nháp của cặp đã gỡ bị xóa

        // Chỉ còn cặp đã chấm: báo lỗi, không gỡ.
        $this->delete($unassign,['vong'=>'ban-ket','project_ids'=>[$p1],'judge_ids'=>[$j1]])->assertSessionHasErrors('judge_ids');
        $this->delete($unassign,['vong'=>'ban-ket','project_ids'=>[],'judge_ids'=>[$j1]])->assertSessionHasErrors('project_ids');

        // Sửa phân công bán kết của một cán bộ không xóa phân công của dự án đã sang chung kết, cũng không gỡ cặp đã chấm (DA-01).
        $this->put(route('admin.competitions.judges.assign',[$competition,$j1]),['vong'=>'ban-ket','project_ids'=>[$p2]])->assertSessionHasNoErrors();
        $this->assertSame([$p1,$p2,$moved],DB::table($pivot)->where('judge_id',$j1)->orderBy('project_id')->pluck('project_id')->map(fn($id)=>(int)$id)->all());
    }
}
