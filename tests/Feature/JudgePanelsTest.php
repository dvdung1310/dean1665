<?php

namespace Tests\Feature;

use App\Models\{Competition, CompetitionAudience, CompetitionCategory, JudgePanel, User};
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Tổ chấm thi: tổ trưởng, tổ phó, thành viên; tổ trưởng/tổ phó xem điểm của tổ. */
class JudgePanelsTest extends TestCase
{
    use RefreshDatabase;

    private Competition $competition;
    private CompetitionTableManager $tables;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->competition = Competition::create(['name' => 'Cuộc thi chấm', 'slug' => 'cuoc-thi-cham', 'is_active' => true, 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addMonth()]);
        $this->tables = app(CompetitionTableManager::class);
        $this->tables->provision($this->competition);
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    /** @return array<int, array{0: User, 1: int}> [user, judge id] */
    private function judges(int $count): array
    {
        $rows = [];
        foreach (range(1, $count) as $i) {
            $user = User::factory()->create(['name' => "Giám khảo $i", 'is_judge' => true]);
            $this->actingAs($this->admin)->post(route('admin.competitions.judges.store', $this->competition), ['user_id' => $user->id])->assertSessionHasNoErrors();
            $rows[] = [$user, (int) DB::table($this->tables->table($this->competition, 'judges'))->where('user_id', $user->id)->value('id')];
        }
        return $rows;
    }

    public function test_admin_configures_panels_with_leader_deputy_and_members(): void
    {
        $science = CompetitionCategory::create(['competition_id' => $this->competition->id, 'name' => 'Khoa học']);
        $thcs = CompetitionAudience::create(['competition_id' => $this->competition->id, 'name' => 'Khối THCS']);
        [[, $j1], [, $j2], [, $j3]] = $this->judges(3);
        $store = route('admin.competitions.panels.store', $this->competition);

        $this->actingAs($this->admin)->get(route('admin.competitions.panels.index', $this->competition))->assertOk()->assertSee('Chưa có tổ chấm thi');
        $this->get(route('admin.competitions.panels.create', $this->competition))->assertOk()->assertSee('Đối tượng dự thi')->assertSee('Khối THCS')->assertSee('Tổ trưởng')->assertSee('Giám khảo 1');
        $this->post($store, ['name' => '', 'roles' => []])->assertSessionHasErrors(['name', 'roles']);
        $this->post($store, ['name' => 'Tổ A', 'roles' => [$j1 => 'leader', $j2 => 'leader']])->assertSessionHasErrors('roles');

        $this->post($store, ['name' => 'Tổ A', 'audience_ids' => [$thcs->id], 'category_ids' => [$science->id], 'roles' => [$j1 => 'leader', $j2 => 'deputy', $j3 => 'member']])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.competitions.panels.index', $this->competition));
        // Một cán bộ có thể ở nhiều tổ, với vai trò khác nhau.
        $this->post($store, ['name' => 'Tổ B', 'roles' => [$j1 => 'member', $j3 => 'leader', $j2 => '']])->assertSessionHasNoErrors();

        $a = JudgePanel::where('name', 'Tổ A')->first();
        $b = JudgePanel::where('name', 'Tổ B')->first();
        $this->assertSame([$thcs->id], $a->audienceIds());
        $this->assertSame([$science->id], $a->categoryIds());
        $this->assertSame(['leader', 'deputy', 'member'], $a->members->pluck('role')->all());
        $this->assertSame([$j3, $j1], $b->members->pluck('judge_id')->map(fn ($id) => (int) $id)->all());

        $this->get(route('admin.competitions.panels.index', $this->competition))->assertOk()
            ->assertSeeInOrder(['Tổ A', 'Khối THCS', 'Khoa học', 'Giám khảo 1', 'Giám khảo 2', '1 người', 'Tổ B', 'Tất cả đối tượng', 'Tất cả lĩnh vực', 'Giám khảo 3', '1 người']);
        $this->get(route('admin.competitions.panels.edit', [$this->competition, $a]))->assertOk()->assertSee('Đang ở: Tổ B');

        $this->put(route('admin.competitions.panels.update', [$this->competition, $a]), ['name' => 'Tổ A1', 'roles' => [$j2 => 'leader']])->assertSessionHasNoErrors();
        $a->refresh();
        $this->assertSame('Tổ A1', $a->name);
        $this->assertSame([], $a->audienceIds());
        $this->assertSame([], $a->categoryIds());
        $this->assertSame([[$j2, 'leader']], $a->members->map(fn ($m) => [(int) $m->judge_id, $m->role])->all());

        $this->delete(route('admin.competitions.panels.destroy', [$this->competition, $b]))->assertRedirect();
        $this->assertDatabaseMissing('judge_panels', ['id' => $b->id]);
        $this->assertDatabaseMissing('judge_panel_members', ['judge_panel_id' => $b->id]);
    }

    public function test_admin_adds_several_judges_at_once(): void
    {
        $users = collect(['Cán bộ Một', 'Cán bộ Hai', 'Cán bộ Ba'])->map(fn ($name) => User::factory()->create(['name' => $name, 'is_judge' => true]));
        $outsider = User::factory()->create(['is_judge' => false]);
        $store = route('admin.competitions.judges.store', $this->competition);
        $index = route('admin.competitions.judges.index', $this->competition);
        $judges = fn () => DB::table($this->tables->table($this->competition, 'judges'))->whereIn('user_id', $users->pluck('id'))->count();

        $this->actingAs($this->admin)->get($index)->assertOk()->assertSee('name="user_ids[]"', false)->assertSee('data-add-all', false);
        $this->post($store, [])->assertSessionHasErrors('user_ids');
        $this->post($store, ['user_ids' => [$users[0]->id, $outsider->id]])->assertSessionHasErrors('user_ids.1');
        $this->assertSame(0, $judges()); // có tài khoản không hợp lệ thì không thêm ai

        $this->post($store, ['user_ids' => [$users[0]->id, $users[1]->id]])->assertSessionHasNoErrors()->assertSessionHas('success', 'Đã thêm 2 cán bộ vào cuộc thi.');
        $this->assertSame(2, $judges());
        $this->get($index)->assertOk()->assertSee('name="user_ids[]" value="'.$users[2]->id.'"', false)->assertDontSee('name="user_ids[]" value="'.$users[0]->id.'"', false);
    }

    public function test_leader_and_deputy_see_scores_of_their_panel_by_category(): void
    {
        $science = CompetitionCategory::create(['competition_id' => $this->competition->id, 'name' => 'Khoa học']);
        $social = CompetitionCategory::create(['competition_id' => $this->competition->id, 'name' => 'Xã hội']);
        $thcs = CompetitionAudience::create(['competition_id' => $this->competition->id, 'name' => 'Khối THCS']);
        $thpt = CompetitionAudience::create(['competition_id' => $this->competition->id, 'name' => 'Khối THPT']);
        [[$leader, $j1], [$deputy, $j2], [$member, $j3], [$outsider, $j4]] = $this->judges(4);
        $panel = JudgePanel::create(['competition_id' => $this->competition->id, 'name' => 'Tổ A', 'audience_ids' => [$thcs->id], 'category_ids' => [$science->id]]);
        $panel->members()->createMany([['judge_id' => $j1, 'role' => 'leader'], ['judge_id' => $j2, 'role' => 'deputy'], ['judge_id' => $j3, 'role' => 'member']]);

        $projects = $this->tables->table($this->competition, 'projects');
        $round = DB::table($this->tables->table($this->competition, 'rounds'))->where('name', 'Vòng bán kết')->value('id');
        $mine = DB::table($projects)->insertGetId(['code' => 'DA-KH', 'title' => 'Dự án khoa học', 'status' => 'reviewed', 'audience_id' => $thcs->id, 'category_id' => $science->id, 'current_round_id' => $round, 'created_at' => now(), 'updated_at' => now()]);
        $otherCategory = DB::table($projects)->insertGetId(['code' => 'DA-XH', 'title' => 'Dự án xã hội', 'status' => 'reviewed', 'audience_id' => $thcs->id, 'category_id' => $social->id, 'current_round_id' => $round, 'created_at' => now(), 'updated_at' => now()]);
        $otherAudience = DB::table($projects)->insertGetId(['code' => 'DA-PT', 'title' => 'Dự án THPT', 'status' => 'reviewed', 'audience_id' => $thpt->id, 'category_id' => $science->id, 'current_round_id' => $round, 'created_at' => now(), 'updated_at' => now()]);
        $unassigned = DB::table($projects)->insertGetId(['code' => 'DA-CPC', 'title' => 'Dự án chưa phân công', 'status' => 'reviewed', 'audience_id' => $thcs->id, 'category_id' => $science->id, 'current_round_id' => $round, 'created_at' => now(), 'updated_at' => now()]);
        $finalRound = DB::table($this->tables->table($this->competition, 'rounds'))->where('name', 'Vòng chung kết')->value('id');
        $finalist = DB::table($projects)->insertGetId(['code' => 'DA-CK', 'title' => 'Dự án chung kết', 'status' => 'reviewed', 'audience_id' => $thcs->id, 'category_id' => $science->id, 'current_round_id' => $finalRound, 'created_at' => now(), 'updated_at' => now()]);
        $this->markProjectsValid($this->competition, $mine, $otherCategory, $otherAudience, $unassigned, $finalist);
        DB::table($this->tables->table($this->competition, 'final_judge'))->insert(['project_id' => $finalist, 'judge_id' => $j2, 'created_at' => now(), 'updated_at' => now()]);
        $pivot = $this->tables->table($this->competition, 'project_judge');
        foreach ([[$mine, $j1], [$mine, $j3], [$otherCategory, $j1], [$otherAudience, $j1], [$mine, $j4]] as [$project, $judge]) {
            DB::table($pivot)->insert(['project_id' => $project, 'judge_id' => $judge, 'created_at' => now(), 'updated_at' => now()]);
        }
        $scores = $this->tables->table($this->competition, 'scores');
        DB::table($scores)->insert(['project_id' => $mine, 'round_id' => $round, 'judge_id' => $j1, 'total_score' => 80, 'created_at' => now(), 'updated_at' => now()]);
        DB::table($scores)->insert(['project_id' => $mine, 'round_id' => $round, 'judge_id' => $j4, 'total_score' => 10, 'created_at' => now(), 'updated_at' => now()]);
        DB::table($scores)->insert(['project_id' => $finalist, 'round_id' => $finalRound, 'judge_id' => $j2, 'total_score' => 91.5, 'created_at' => now(), 'updated_at' => now()]);

        $url = route('judge.panel', [$this->competition, $panel->id]);
        $this->actingAs($leader)->get(route('judge.competition.projects', $this->competition))->assertOk()->assertSee('Điểm của tổ')->assertSee($url, false);
        $this->get($url)->assertOk()
            ->assertSee('Điểm của Tổ A')->assertSee('Dự án khoa học')->assertSee('80,00')->assertSee('Chưa chấm')
            ->assertSee('Dự án chưa phân công')  // mọi dự án thuộc lĩnh vực/đối tượng của tổ
            ->assertSee('Dự án chung kết')       // dự án vào chung kết vẫn có ở bán kết
            ->assertSee('Đã chấm <b>1/1</b>', false)->assertSee('Đã chấm <b>0/1</b>', false)  // tổng hợp theo thành viên
            ->assertDontSee('91,50')
            ->assertSee('Đối tượng: Khối THCS')
            ->assertDontSee('Dự án xã hội')   // ngoài lĩnh vực của tổ
            ->assertDontSee('Dự án THPT')     // ngoài đối tượng của tổ
            ->assertDontSee('10,00');         // điểm của cán bộ ngoài tổ
        $this->get(route('judge.panel', [$this->competition, $panel->id, 'vong' => 'chung-ket']))->assertOk()
            ->assertSee('VÒNG CHUNG KẾT')->assertSee('Dự án chung kết')->assertSee('91,50')
            ->assertDontSee('Dự án khoa học')->assertDontSee('Dự án chưa phân công');
        $this->actingAs($deputy)->get($url)->assertOk()->assertSee('Dự án khoa học');

        // Mỗi hàng chỉ có giám khảo được phân công: J1, J3 ở dự án khoa học; J2 không được phân công ở bán kết.
        $html = $this->get($url)->getContent();
        $this->assertSame(1, substr_count($html, 'class="judge-score" data-member-col="'.$j1.'"'));
        $this->assertSame(1, substr_count($html, 'class="judge-score" data-member-col="'.$j3.'"'));
        $this->assertStringNotContainsString('class="judge-score" data-member-col="'.$j2.'"', $html);
        $this->assertStringNotContainsString('<tr class="is-gap"', $html);

        // Dữ liệu để sắp xếp theo điểm trung bình; dự án chưa có điểm để trống.
        $this->assertStringContainsString('data-panel-sort', $html);
        $this->assertStringContainsString('data-average="80"', $html);
        $this->assertStringContainsString('data-average=""', $html);

        // Chênh đúng 20 điểm thì hàng nền đỏ, dưới 20 thì không.
        DB::table($scores)->insert(['project_id' => $mine, 'round_id' => $round, 'judge_id' => $j3, 'total_score' => 60, 'created_at' => now(), 'updated_at' => now()]);
        $this->get($url)->assertOk()->assertSee('<tr class="is-gap"', false)->assertSee('Chênh lệch 20,00 điểm');
        DB::table($scores)->where(['project_id' => $mine, 'judge_id' => $j3])->update(['total_score' => 60.5]);
        $this->get($url)->assertOk()->assertDontSee('<tr class="is-gap"', false);

        $this->actingAs($member)->get(route('judge.competition.projects', $this->competition))->assertOk()->assertDontSee($url, false);
        $this->get($url)->assertForbidden();
        $this->actingAs($outsider)->get($url)->assertForbidden();
    }

    public function test_judge_account_page_syncs_panel_roles(): void
    {
        [[$first, $j1]] = $this->judges(1);
        $a = JudgePanel::create(['competition_id' => $this->competition->id, 'name' => 'Tổ A']);
        $b = JudgePanel::create(['competition_id' => $this->competition->id, 'name' => 'Tổ B']);
        $a->members()->create(['judge_id' => $j1, 'role' => 'leader']);
        $newcomer = User::factory()->create(['name' => 'Cán bộ mới', 'is_judge' => true]);
        $account = fn (User $user, array $panels) => ['name' => $user->name, 'email' => $user->email, 'panels' => $panels];

        $this->actingAs($this->admin)->get(route('admin.judge-accounts.edit', $newcomer))->assertOk()
            ->assertSee('Tổ chấm thi')->assertSee('Tổ A')->assertSee('Tổ B')->assertSee('Giám khảo 1');
        // Tổ A đã có tổ trưởng.
        $this->put(route('admin.judge-accounts.update', $newcomer), $account($newcomer, [$a->id => 'leader']))->assertSessionHasErrors("panels.{$a->id}");

        // Xếp vào nhiều tổ: tự thêm cán bộ vào cuộc thi.
        $this->put(route('admin.judge-accounts.update', $newcomer), $account($newcomer, [$a->id => 'deputy', $b->id => 'leader']))->assertSessionHasNoErrors();
        $judgeId = (int) DB::table($this->tables->table($this->competition, 'judges'))->where('user_id', $newcomer->id)->value('id');
        $this->assertNotSame(0, $judgeId);
        $this->assertSame('deputy', $a->members()->where('judge_id', $judgeId)->value('role'));
        $this->assertSame('leader', $b->members()->where('judge_id', $judgeId)->value('role'));

        // Hai nơi cùng một dữ liệu.
        $this->get(route('admin.competitions.panels.index', $this->competition))->assertOk()->assertSee('Cán bộ mới');
        $this->get(route('admin.judge-accounts.index'))->assertOk()->assertSee('Tổ phó')->assertSee('Tổ B');
        $this->put(route('admin.competitions.panels.update', [$this->competition, $b]), ['name' => 'Tổ B', 'roles' => [$judgeId => 'member', $j1 => 'leader']])->assertSessionHasNoErrors();
        $this->get(route('admin.judge-accounts.edit', $newcomer))->assertOk()->assertSee('<option value="member" selected', false);

        // Bỏ khỏi tổ.
        $this->put(route('admin.judge-accounts.update', $newcomer), $account($newcomer, [$a->id => '', $b->id => 'member']))->assertSessionHasNoErrors();
        $this->assertFalse($a->members()->where('judge_id', $judgeId)->exists());
        $this->assertSame('leader', $a->members()->where('judge_id', $j1)->value('role'));
    }
}
