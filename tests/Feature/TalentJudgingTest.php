<?php

namespace Tests\Feature;

use App\Models\{Competition, CompetitionAudience, JudgePanel, TalentCandidate, TalentMemberScore, TalentProjectPick, User};
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** BGK chung kết chấm cá nhân từng thành viên theo tiêu chí Talent Pool; thành viên được chấm vào danh sách Talent Pool. */
class TalentJudgingTest extends TestCase
{
    use RefreshDatabase;

    private Competition $competition;
    private CompetitionTableManager $tables;
    private User $admin;
    private int $project;
    /** @var array<int, User> */
    private array $judges = [];
    /** @var array<string, int> */
    private array $members = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->competition = Competition::create(['name' => 'Cuộc thi Talent', 'slug' => 'cuoc-thi-talent', 'is_active' => true, 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addMonth()]);
        $audience = CompetitionAudience::create(['competition_id' => $this->competition->id, 'name' => 'THPT']);
        $this->tables = app(CompetitionTableManager::class);
        $this->tables->provision($this->competition);
        $final = (int) DB::table($this->tables->table($this->competition, 'rounds'))->where('name', 'Vòng chung kết')->value('id');
        $this->project = DB::table($this->tables->table($this->competition, 'projects'))->insertGetId(['code' => 'DA-TL', 'title' => 'Dự án chung kết', 'status' => 'reviewed', 'audience_id' => $audience->id, 'current_round_id' => $final, 'created_at' => now(), 'updated_at' => now()]);
        $this->markProjectsValid($this->competition, $this->project);
        foreach (['An', 'Bình', 'Chi', 'Dũng'] as $i => $name) {
            $this->members[$name] = DB::table($this->tables->table($this->competition, 'members'))->insertGetId(['project_id' => $this->project, 'name' => $name, 'role' => $i === 0 ? 'leader' : 'member', 'data' => json_encode(['school' => 'THPT A'])]);
        }
        $panel = JudgePanel::create(['competition_id' => $this->competition->id, 'name' => 'BGK THPT', 'audience_ids' => [], 'category_ids' => []]);
        foreach (range(1, 3) as $i) {
            $user = User::factory()->create(['name' => 'Giám khảo '.$i, 'is_judge' => true]);
            $this->actingAs($this->admin)->post(route('admin.competitions.judges.store', $this->competition), ['user_id' => $user->id]);
            $judgeId = (int) DB::table($this->tables->table($this->competition, 'judges'))->where('user_id', $user->id)->value('id');
            DB::table($this->tables->table($this->competition, 'project_judge'))->where('judge_id', $judgeId)->delete();
            DB::table($this->tables->table($this->competition, 'final_judge'))->insert(['project_id' => $this->project, 'judge_id' => $judgeId, 'created_at' => now(), 'updated_at' => now()]);
            TalentProjectPick::create(['competition_id' => $this->competition->id, 'project_id' => $this->project, 'judge_id' => $judgeId]);
            $panel->members()->create(['judge_id' => $judgeId, 'role' => $i === 1 ? 'leader' : 'member']);
            $this->judges[$i] = $user;
        }
        $criteria = collect(range(1, 5))->map(fn ($i) => ['name' => 'Tiêu chí '.$i, 'max' => 20, 'indicators' => $i === 1 ? 'Chủ động, sáng tạo' : ''])->all();
        $this->actingAs($this->admin)->put(route('admin.competitions.talent.criteria', $this->competition), ['criteria' => $criteria])->assertSessionHasNoErrors();
    }

    /** Phiếu một giám khảo: [tên => [điểm mỗi tiêu chí, đồng ý]]. */
    private function score(int $judge, array $sheet)
    {
        $members = collect($sheet)->mapWithKeys(fn ($row, $name) => [$this->members[$name] => ['scores' => array_fill(0, 5, $row[0]), 'agree' => $row[1] ? 1 : 0]])->all();

        return $this->actingAs($this->judges[$judge])->post(route('judge.score-members', [$this->competition, $this->project]), ['members' => $members]);
    }

    public function test_final_judges_score_members_and_talent_pool_applies_conditions(): void
    {
        $this->actingAs($this->judges[1])->get(route('judge.show', [$this->competition, $this->project, 'vong' => 'chung-ket']))
            ->assertOk()->assertSee('Chấm điểm cá nhân các thành viên trong nhóm')->assertSee('Chủ động, sáng tạo')->assertSee('Dũng');

        // Phải chấm đủ 05 tiêu chí cho một thành viên (hoặc để trống cả 05).
        $this->actingAs($this->judges[1])->post(route('judge.score-members', [$this->competition, $this->project]), ['members' => [$this->members['An'] => ['scores' => [18]]]])
            ->assertSessionHasErrors();

        // An 19 (3/3 đồng ý), Bình 18 (2/3), Chi 17 (3/3) → cả ba đạt điểm & phiếu, nhưng BGK chỉ lấy 02 người cao nhất; Dũng 15 (<80).
        foreach (range(1, 3) as $j) {
            $this->score($j, ['An' => [19, true], 'Bình' => [18, $j !== 3], 'Chi' => [17, true], 'Dũng' => [15, true]])->assertSessionHasNoErrors();
        }
        $this->assertSame(12, TalentMemberScore::count());

        $this->actingAs($this->admin)->get(route('admin.competitions.talent.index', $this->competition))->assertOk()
            ->assertSee('Kết quả chấm cá nhân của BGK Vòng chung kết')->assertSee('Đủ điều kiện đề xuất')->assertSee('Ngoài 02 cá nhân/BGK');
        $candidates = TalentCandidate::all()->keyBy('name');
        $this->assertCount(4, $candidates);
        $this->assertEquals(95, $candidates['An']->total(5));
        $this->assertSame([2, 3], [$candidates['Bình']->votes_for, $candidates['Bình']->votes_total]);

        $approve = fn (string $name) => $this->put(route('admin.competitions.talent.update', [$this->competition, $candidates[$name]]), ['status' => 'approved', 'scores' => [1, 1, 1, 1, 1], 'votes_for' => 0, 'votes_total' => 1]);
        $approve('Chi')->assertSessionHasErrors('status');   // hạng 3 trong BGK
        $approve('Dũng')->assertSessionHasErrors('status');  // 75 điểm < 80
        $approve('An')->assertSessionHasNoErrors();
        $this->assertSame('approved', $candidates['An']->fresh()->status);
        $this->assertEquals(95, $candidates['An']->fresh()->total(5)); // điểm BGK không bị ghi đè từ biểu mẫu

        // Giám khảo xóa hết điểm của một thành viên chưa duyệt → thành viên rời danh sách.
        foreach (range(1, 3) as $j) {
            $this->actingAs($this->judges[$j])->post(route('judge.score-members', [$this->competition, $this->project]), ['members' => [$this->members['Dũng'] => ['scores' => []]]])->assertSessionHasNoErrors();
        }
        $this->assertNull(TalentCandidate::where('name', 'Dũng')->first());
    }

    public function test_member_scores_tab_lists_every_finalist_member_with_judge_scores(): void
    {
        $this->score(1, ['An' => [19, true], 'Bình' => [16, false]])->assertSessionHasNoErrors();
        $this->score(2, ['An' => [17, true]])->assertSessionHasNoErrors();
        $url = fn (array $query = []) => route('admin.competitions.talent.index', [$this->competition, 'muc' => 'diem-thanh-vien'] + $query);

        $this->actingAs($this->admin)->get($url())->assertOk()
            ->assertSee('Điểm thành viên Chung kết')->assertSee('DA-TL · Dự án chung kết')
            ->assertSee('Giám khảo 1: <b>95</b> ✓', false)->assertSee('Giám khảo 2: <b>85</b> ✓', false)->assertSee('Giám khảo 3: chưa chấm')
            ->assertSee('Bình')->assertSee('Chi')->assertSee('Dũng')->assertSee('Chưa được chấm')
            ->assertSeeInOrder(['An', '90', '2/2']);

        $this->get($url(['scored' => 'yes']))->assertOk()->assertSee('An')->assertSee('Bình')->assertDontSee('Dũng');
        $this->get($url(['scored' => 'no']))->assertOk()->assertSee('Chi')->assertDontSee('Giám khảo 1: <b>95</b>', false);
        $this->get($url(['q' => 'Dũng']))->assertOk()->assertSee('Dũng')->assertDontSee('Chi');
    }

    public function test_judges_pick_projects_before_scoring_members_and_admin_only_views(): void
    {
        TalentProjectPick::query()->delete();
        $projects = $this->tables->table($this->competition, 'projects');
        $semifinalist = DB::table($projects)->insertGetId(['code' => 'DA-BK', 'title' => 'Dự án chưa vào chung kết', 'status' => 'reviewed', 'created_at' => now(), 'updated_at' => now()]);
        $this->markProjectsValid($this->competition, $semifinalist);
        $admin = fn (string $tab) => $this->actingAs($this->admin)->get(route('admin.competitions.talent.index', [$this->competition, 'muc' => $tab]))->assertOk();
        $show = route('judge.show', [$this->competition, $this->project, 'vong' => 'chung-ket']);
        $list = route('judge.competition.projects', [$this->competition, 'vong' => 'chung-ket']);
        $pick = fn (int $judge, int $on, string $from = 'show') => $this->actingAs($this->judges[$judge])->from($from === 'list' ? $list : $show)
            ->put(route('judge.talent-pick', [$this->competition, $this->project]), ['selected' => $on, 'from' => $from]);
        $heading = 'Chấm điểm cá nhân các thành viên trong nhóm';

        // Chưa giám khảo nào chọn: trang quản trị chỉ xem, không có biểu mẫu chọn.
        $admin('du-an-chung-ket')->assertSee('Dự án chung kết')->assertDontSee('DA-BK')->assertSee('0/3 giám khảo chọn')->assertSeeInOrder(['Giám khảo 1', 'Chưa chọn', 'Giám khảo 2', 'Chưa chọn', 'Giám khảo 3', 'Chưa chọn'])
            ->assertDontSee('name="project_ids[]"', false)->assertSee(route('admin.competitions.projects.show', [$this->competition, $this->project]), false);
        $admin('diem-thanh-vien')->assertSee('Chưa có dự án nào được giám khảo chọn vào Talent Pool.');
        $this->post(route('admin.competitions.talent.store', $this->competition), ['member_id' => $this->members['An']])->assertStatus(422);

        // Giám khảo chưa chọn thì chưa chấm được thành viên.
        $this->actingAs($this->judges[1])->get($list)->assertOk()->assertSee('Chưa chọn')->assertSee('Chọn vào Talent Pool');
        $this->get($show)->assertOk()->assertSee('Bước 1')->assertSee('Điểm trung bình Vòng bán kết')->assertDontSee($heading);
        $this->score(1, ['An' => [19, true]])->assertForbidden();

        // Chọn xong mới mở phần chấm; lựa chọn của mỗi giám khảo là riêng.
        $pick(1, 1, 'list')->assertRedirect($list.'#du-an-'.$this->competition->id.'-'.$this->project);
        $pick(1, 1)->assertRedirect($show.'#jd-talent');
        $this->assertSame(1, TalentProjectPick::count());
        $this->get($show)->assertOk()->assertSee($heading);
        $this->actingAs($this->judges[2])->get($show)->assertOk()->assertDontSee($heading);
        $this->score(2, ['An' => [19, true]])->assertForbidden();
        $admin('du-an-chung-ket')->assertSee('1/3 giám khảo chọn')->assertSeeInOrder(['Giám khảo 1', 'Đã chọn', 'Giám khảo 2', 'Chưa chọn', 'Giám khảo 3', 'Chưa chọn']);
        $admin('diem-thanh-vien')->assertSee('Giám khảo 1: chưa chấm')->assertSee('Giám khảo 2: chưa chọn dự án');

        // "Không chọn" khác "Chưa chọn"; không ai chọn thì dự án không có trong Talent Pool.
        $pick(1, 0)->assertSessionHasNoErrors();
        $this->get($show)->assertOk()->assertSee('Bạn đã không chọn dự án này.')->assertDontSee($heading);
        $this->get($list)->assertOk()->assertSee('Không chọn');
        $this->score(1, ['An' => [19, true]])->assertForbidden();
        $admin('du-an-chung-ket')->assertSee('0/3 giám khảo chọn')->assertSeeInOrder(['Giám khảo 1', 'Không chọn', 'Giám khảo 2', 'Chưa chọn']);
        $admin('diem-thanh-vien')->assertSee('Chưa có dự án nào được giám khảo chọn vào Talent Pool.');
        $pick(1, 1);
        $this->score(1, ['An' => [19, true]])->assertSessionHasNoErrors();
        $this->get($list)->assertOk()->assertSee('Đã chấm 1/4 thành viên')->assertSee('95,00');

        // Đã chấm thì phải xóa điểm trước khi bỏ chọn.
        $pick(1, 0)->assertSessionHasErrors('selected');
        $this->assertTrue(TalentProjectPick::sole()->selected);
    }

    public function test_final_project_score_sheet_is_hidden_but_can_be_reenabled(): void
    {
        $rounds = $this->tables->table($this->competition, 'rounds');
        $final = (int) DB::table($rounds)->where('name', 'Vòng chung kết')->value('id');
        $audience = (int) DB::table($this->tables->table($this->competition, 'projects'))->where('id', $this->project)->value('audience_id');
        $id = '33333333-3333-4333-8333-333333333333';
        DB::table($rounds)->where('id', $final)->update(['criteria' => json_encode([['id' => $id, 'audience_id' => $audience, 'parent_id' => null, 'name' => 'Thuyết trình chung kết', 'max_score' => 50, 'sort_order' => 1]])]);
        $show = route('judge.show', [$this->competition, $this->project, 'vong' => 'chung-ket']);
        $score = fn () => $this->actingAs($this->judges[1])->post(route('judge.score', [$this->competition, $this->project]), ['round_id' => $final, 'action' => 'submit', 'criteria_scores' => [$id => 40]]);

        $this->actingAs($this->judges[1])->get($show)->assertOk()->assertDontSee('Thuyết trình chung kết')->assertDontSee('<form class="jd-sheet"', false);
        $score()->assertSessionHasErrors('round_id');
        $this->assertSame(0, DB::table($this->tables->table($this->competition, 'scores'))->count());

        config(['judging.final_project_scoring' => true]);
        $this->get($show)->assertOk()->assertSee('Thuyết trình chung kết')->assertSee('<form class="jd-sheet"', false);
        $score()->assertSessionHasNoErrors();
    }

    public function test_only_final_round_judges_can_score_members(): void
    {
        $semi = User::factory()->create(['is_judge' => true]);
        $this->actingAs($this->admin)->post(route('admin.competitions.judges.store', $this->competition), ['user_id' => $semi->id]);
        $semiId = (int) DB::table($this->tables->table($this->competition, 'judges'))->where('user_id', $semi->id)->value('id');
        DB::table($this->tables->table($this->competition, 'project_judge'))->updateOrInsert(['project_id' => $this->project, 'judge_id' => $semiId], ['created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($semi)->post(route('judge.score-members', [$this->competition, $this->project]), ['members' => []])->assertForbidden();
        $this->actingAs($semi)->put(route('judge.talent-pick', [$this->competition, $this->project]), ['selected' => 1])->assertForbidden();
        $this->actingAs($semi)->get(route('judge.show', [$this->competition, $this->project]))->assertOk()->assertDontSee('Chấm điểm cá nhân các thành viên trong nhóm');
    }
}
