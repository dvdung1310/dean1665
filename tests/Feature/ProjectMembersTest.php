<?php

namespace Tests\Feature;

use App\Models\{Competition, Submitter, User};
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Services\CompetitionTableManager;
use App\Support\ProjectMembers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProjectMembersTest extends TestCase
{
    use RefreshDatabase;

    private Competition $competition;
    private CompetitionTableManager $tables;

    protected function setUp(): void
    {
        parent::setUp();
        $this->competition = Competition::create(['name' => 'Cuộc thi TV', 'slug' => 'cuoc-thi-tv', 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addDay(), 'is_active' => true]);
        $this->tables = app(CompetitionTableManager::class);
        $this->tables->provision($this->competition);
        $pdo = DB::connection()->getPdo();
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
        }
    }

    private function member(int $i): array
    {
        return ['name' => "Thành viên $i", 'birth_date' => '2008-01-0'.($i % 9 + 1), 'class' => 'Lớp 11A', 'team_role' => 'Vai trò '.$i, 'task' => 'Phần việc '.$i, 'phone' => '', 'email' => ''];
    }

    private function base(array $extra = []): array
    {
        return $extra + ['status' => 'draft', 'project_title' => 'Dự án TV'];
    }

    public function test_draft_saves_leader_and_member_details(): void
    {
        $this->actingAsOfficer([], false);
        $this->post(route('submissions.store', $this->competition), $this->base([
            'leader_name' => 'Trưởng nhóm A', 'leader_birth_date' => '2007-03-04', 'leader_task' => 'Điều phối',
            'members' => [$this->member(1), ['name' => '', 'birth_date' => '', 'class' => '', 'team_role' => '', 'task' => ''], $this->member(2)],
        ]))->assertRedirect(route('portal.projects'))->assertSessionHasNoErrors();

        $table = $this->tables->table($this->competition, 'members');
        $this->assertSame(3, DB::table($table)->count(), 'Dòng trống phải bị bỏ qua');
        $leader = json_decode(DB::table($table)->where('role', 'leader')->value('data'), true);
        $this->assertSame(['2007-03-04', 'Điều phối'], [$leader['birth_date'], $leader['task']]);
        $member = json_decode(DB::table($table)->where('name', 'Thành viên 1')->value('data'), true);
        $this->assertSame(['Lớp 11A', 'Vai trò 1', 'Phần việc 1'], [$member['class'], $member['team_role'], $member['task']]);
    }

    public function test_team_is_limited_to_five_people(): void
    {
        $this->actingAsOfficer([], false);
        $this->post(route('submissions.store', $this->competition), $this->base([
            'members' => array_map(fn ($i) => $this->member($i), range(1, ProjectMembers::MAX_MEMBERS + 1)),
        ]))->assertSessionHasErrors('members');
        $this->assertSame(0, DB::table($this->tables->table($this->competition, 'projects'))->count());
    }

    public function test_official_submission_requires_every_member_detail(): void
    {
        $this->actingAsOfficer([], false);
        $this->post(route('submissions.store', $this->competition), $this->base([
            'status' => 'submitted', 'members' => [['name' => 'Thiếu thông tin']],
        ]))->assertSessionHasErrors(['members.0.birth_date', 'members.0.class', 'members.0.team_role', 'members.0.task', 'leader_birth_date', 'leader_task']);
    }

    public function test_officer_can_edit_and_remove_members(): void
    {
        $officer = Submitter::create(['name' => 'Cán bộ', 'email' => 'cb@example.com', 'phone' => '0912345678', 'password' => '0912345678']);
        $id = DB::table($this->tables->table($this->competition, 'projects'))->insertGetId(['code' => 'DA-1', 'title' => 'Dự án', 'status' => 'draft', 'submitted_by' => $officer->id, 'data' => '{}', 'created_at' => now(), 'updated_at' => now()]);
        $members = $this->tables->table($this->competition, 'members');
        foreach ([1, 2] as $i) DB::table($members)->insert(['project_id' => $id, 'role' => 'member', 'name' => "Cũ $i", 'data' => '{}', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($officer, 'submitter')->get(route('portal.edit', [$this->competition, $id]))->assertOk()->assertSee('Cũ 2');
        $this->put(route('portal.update', [$this->competition, $id]), [
            'status' => 'draft', 'title' => 'Dự án',
            'leader' => ['name' => 'Trưởng', 'school' => '', 'phone' => '', 'email' => '', 'class' => '', 'birth_date' => '2007-01-01', 'task' => 'Điều phối'],
            'edit_members' => '1', 'members' => [array_replace($this->member(1), ['name' => 'Cũ 1 đã sửa'])],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Cũ 1 đã sửa'], DB::table($members)->where('project_id', $id)->where('role', 'member')->pluck('name')->all());
        $this->assertSame('Phần việc 1', json_decode(DB::table($members)->where('name', 'Cũ 1 đã sửa')->value('data'), true)['task']);
        $this->get(route('portal.show', [$this->competition, $id]))->assertOk()
            ->assertSee('Phần việc trực tiếp thực hiện')->assertSee('Cũ 1 đã sửa')->assertSee('Vai trò 1')->assertSee('01/01/2007');
    }

    public function test_officer_cannot_exceed_member_limit_when_editing(): void
    {
        $officer = Submitter::create(['name' => 'Cán bộ', 'email' => 'cb2@example.com', 'phone' => '0912345679', 'password' => '0912345679']);
        $id = DB::table($this->tables->table($this->competition, 'projects'))->insertGetId(['code' => 'DA-2', 'title' => 'Dự án', 'status' => 'draft', 'submitted_by' => $officer->id, 'data' => '{}', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($officer, 'submitter')->put(route('portal.update', [$this->competition, $id]), [
            'status' => 'draft', 'title' => 'Dự án', 'edit_members' => '1',
            'members' => array_map(fn ($i) => $this->member($i), range(1, 5)),
        ])->assertSessionHasErrors('members');
    }

    public function test_admin_sees_edits_and_exports_member_details(): void
    {
        $officer = Submitter::create(['name' => 'Cán bộ', 'email' => 'cb3@example.com', 'phone' => '0912345670', 'password' => '0912345670']);
        $category = $this->competition->categories()->create(['name' => 'Công nghệ']);
        $audience = $this->competition->audiences()->create(['name' => 'Sinh viên']);
        $rounds = $this->tables->table($this->competition, 'rounds');
        $this->tables->ensureDefaultRounds($rounds);
        $round = DB::table($rounds)->value('id');
        $id = DB::table($this->tables->table($this->competition, 'projects'))->insertGetId(['code' => 'DA-3', 'title' => 'Dự án admin', 'status' => 'submitted', 'category_id' => $category->id, 'audience_id' => $audience->id, 'current_round_id' => $round, 'submitted_by' => $officer->id, 'data' => json_encode(['officer' => ['name' => 'Cán bộ'], 'leader' => ['name' => 'Trưởng X', 'birth_date' => '2006-02-03', 'task' => 'Điều phối']]), 'created_at' => now(), 'updated_at' => now()]);
        $members = $this->tables->table($this->competition, 'members');
        DB::table($members)->insert(['project_id' => $id, 'role' => 'leader', 'name' => 'Trưởng X', 'data' => json_encode(ProjectMembers::leaderData(['class' => 'K65', 'birth_date' => '2006-02-03', 'task' => 'Điều phối'])), 'created_at' => now(), 'updated_at' => now()]);
        DB::table($members)->insert(['project_id' => $id, 'role' => 'member', 'name' => 'Thành viên Y', 'data' => json_encode(ProjectMembers::memberData($this->member(3))), 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs(User::factory()->create(['is_admin' => true]), 'web');
        $this->get(route('admin.competitions.projects.show', [$this->competition, $id]))->assertOk()
            ->assertSee('Thành viên Y')->assertSee('Vai trò 3')->assertSee('Phần việc 3')->assertSee('03/02/2006');
        $this->get(route('admin.competitions.projects.edit', [$this->competition, $id]))->assertOk()
            ->assertSee('name="members[0][task]"', false)->assertSee('Phần việc 3')->assertSee('name="leader_task"', false)
            ->assertSeeInOrder(['Cán bộ nộp bài', 'Công văn cử dự thi', '<b>01</b> Thông tin đội thi', 'Thông tin người hướng dẫn', 'Trạng thái hồ sơ', '<b>02</b> Thông tin dự án', 'Thông tin bổ sung'], false)
            ->assertDontSee('name="leader_phone"', false)->assertDontSee('name="officer_name"', false)->assertDontSee('name="registration_letter"', false);

        $editUrl = route('admin.competitions.projects.edit', [$this->competition, $id]);
        $this->from($editUrl)->put(route('admin.competitions.projects.update', [$this->competition, $id]), [
            'title' => '', 'category_id' => 999999, 'audience_id' => $audience->id, 'current_round_id' => $round, 'status' => 'submitted',
            'officer_name' => '', 'leader_name' => 'Trưởng X', 'members' => [['name' => 'Thiếu ngày sinh']],
        ])->assertRedirect($editUrl)->assertSessionHasErrors([
            'title' => 'Vui lòng nhập tên dự án.', 'officer_name' => 'Vui lòng nhập họ tên người đại diện.',
        ]);
        $this->get($editUrl)->assertOk()->assertSee('Chưa lưu được: vui lòng kiểm tra')->assertSee('Vui lòng nhập tên dự án.')->assertSee('novalidate', false);
        $this->from($editUrl)->put(route('admin.competitions.projects.update', [$this->competition, $id]), [
            'title' => 'Dự án admin', 'category_id' => 999999, 'audience_id' => $audience->id, 'current_round_id' => $round, 'status' => 'submitted',
            'officer_name' => 'Cán bộ', 'leader_name' => 'Trưởng X',
            'mentors' => [['name' => 'Cô Hướng Dẫn', 'unit' => 'Trường A', 'role' => 'Hướng dẫn chuyên môn']],
        ])->assertRedirect($editUrl)->assertSessionHasErrors(['category_id' => 'Lĩnh vực không thuộc cuộc thi này, vui lòng chọn lại.']);

        $this->put(route('admin.competitions.projects.update', [$this->competition, $id]), [
            'title' => 'Dự án admin', 'category_id' => $category->id, 'audience_id' => $audience->id, 'current_round_id' => $round, 'status' => 'submitted',
            'leader_name' => 'Trưởng X', 'leader_birth_date' => '2006-02-03', 'leader_task' => 'Điều phối mới',
            'members' => [array_replace($this->member(4), ['name' => 'Thành viên Z'])],
            'mentors' => [['name' => 'Cô Hướng Dẫn', 'unit' => 'Trường A', 'role' => 'Hướng dẫn chuyên môn']],
        ])->assertSessionHasNoErrors();
        $this->assertSame(['Trưởng X', 'Thành viên Z'], DB::table($members)->where('project_id', $id)->orderBy('id')->pluck('name')->all());

        $response = $this->get(route('admin.competitions.projects.export', $this->competition))->assertOk();
        $sheet = IOFactory::load($response->getFile()->getPathname())->getActiveSheet();
        $found = false;
        foreach ($sheet->getRowIterator(4, 4) as $row) foreach ($row->getCellIterator() as $cell) {
            if (str_contains((string) $cell->getValue(), 'Thành viên Z – ')) $found = str_contains($cell->getValue(), 'Phần việc 4');
        }
        $this->assertTrue($found, 'File Excel phải có cột thành viên đội thi');
    }

    public function test_admin_sees_flags_for_members_duplicated_across_projects(): void
    {
        $projects = $this->tables->table($this->competition, 'projects');
        $members = $this->tables->table($this->competition, 'members');
        $project = fn (string $code, string $status = 'submitted') => DB::table($projects)->insertGetId(['code' => $code, 'title' => 'Dự án '.$code, 'status' => $status, 'data' => '{}', 'created_at' => now(), 'updated_at' => now()]);
        $person = fn (int $projectId, string $name, ?string $birth, ?string $school, string $role = 'member') => DB::table($members)->insert(['project_id' => $projectId, 'role' => $role, 'name' => $name, 'data' => json_encode(['birth_date' => $birth, 'school' => $school]), 'created_at' => now(), 'updated_at' => now()]);
        [$a, $b, $c, $d, $hidden] = [$project('DA-A'), $project('DA-B', 'draft'), $project('DA-C'), $project('DA-D'), $project('DA-H', 'hidden')];
        $person($a, 'Nguyễn Văn An', '2008-05-01', 'Trường THPT Chu Văn An', 'leader');
        $person($b, '  nguyen van  AN ', '2008-05-01', 'THPT Chu Văn An');   // same person: case, accents, spaces, "Trường" prefix
        $person($c, 'Nguyễn Văn An', '2008-05-01', 'THPT Lê Lợi');          // same name and birthday, other school
        $person($c, 'Trần Thị Bình', '2009-01-02', null);
        $person($d, 'Trần Thị Bình', '2009-01-02', 'THCS Nguyễn Du');        // school missing on one side: still flagged
        $person($d, 'Lê Cường', '2008-05-01', 'THPT Chu Văn An');
        $person($hidden, 'Lê Cường', '2008-05-01', 'THPT Chu Văn An');       // hidden projects are ignored
        $person($a, 'Phạm Dũng', null, 'THPT Chu Văn An');
        $person($b, 'Phạm Dũng', null, 'THPT Chu Văn An');                   // no birthday: not compared

        $found = app(\App\Services\DuplicateMembers::class)->forCompetition($this->competition);
        $this->assertEqualsCanonicalizing([$a, $b, $c, $d], $found->keys()->all());
        $this->assertSame([$b], array_column($found[$a][0]['others'], 'project_id'));
        $this->assertSame(['Trần Thị Bình'], $found[$c]->pluck('name')->all());

        $this->actingAs(User::factory()->create(['is_admin' => true]), 'web');
        $this->get(route('admin.competitions.projects.index', $this->competition))->assertOk()->assertDontSee('Gắn cờ (')->assertDontSee('project-flag-badge');
        $this->get(route('admin.competitions.flags.index', $this->competition))->assertOk()
            ->assertSee('Trùng thành viên giữa các dự án')->assertSee('DA-A — Dự án DA-A', false)
            ->assertSee('DA-B — Dự án DA-B', false)->assertDontSee('DA-H —', false);
    }
}
