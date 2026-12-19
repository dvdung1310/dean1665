<?php

namespace Tests\Feature;

use App\Models\{Competition, CompetitionAudience, JudgePanel, TalentCandidate, TalentMemberScore, User};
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

    public function test_only_final_round_judges_can_score_members(): void
    {
        $semi = User::factory()->create(['is_judge' => true]);
        $this->actingAs($this->admin)->post(route('admin.competitions.judges.store', $this->competition), ['user_id' => $semi->id]);
        $semiId = (int) DB::table($this->tables->table($this->competition, 'judges'))->where('user_id', $semi->id)->value('id');
        DB::table($this->tables->table($this->competition, 'project_judge'))->updateOrInsert(['project_id' => $this->project, 'judge_id' => $semiId], ['created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($semi)->post(route('judge.score-members', [$this->competition, $this->project]), ['members' => []])->assertForbidden();
        $this->actingAs($semi)->get(route('judge.show', [$this->competition, $this->project]))->assertOk()->assertDontSee('Chấm điểm cá nhân các thành viên trong nhóm');
    }
}
