<?php

namespace Tests\Feature;

use App\Models\{Competition, ProjectFlag, User};
use App\Services\{CompetitionTableManager, ProjectFlagScanner};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProjectFlagsTest extends TestCase
{
    use RefreshDatabase;

    private Competition $competition;
    private CompetitionTableManager $tables;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tables = app(CompetitionTableManager::class);
        $this->competition = $this->competition('Cuộc thi cờ', 'cuoc-thi-co');
        $pdo = DB::connection()->getPdo();
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
        }
    }

    private function competition(string $name, string $slug): Competition
    {
        $competition = Competition::create(['name' => $name, 'slug' => $slug, 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addDay(), 'is_active' => true]);
        $this->tables->provision($competition);

        return $competition;
    }

    private function project(Competition $competition, string $code, array $attributes = [], array $data = []): int
    {
        return DB::table($this->tables->table($competition, 'projects'))->insertGetId($attributes + [
            'code' => $code, 'title' => 'Dự án '.$code, 'status' => 'submitted', 'submitted_by' => null,
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function member(int $projectId, string $name, string $birth, string $role = 'member'): void
    {
        DB::table($this->tables->table($this->competition, 'members'))->insert(['project_id' => $projectId, 'role' => $role, 'name' => $name,
            'data' => json_encode(['birth_date' => $birth, 'school' => 'THPT A']), 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_flags_page_lists_only_flagged_projects_with_reasons_and_links(): void
    {
        $other = $this->competition('Cuộc thi năm trước', 'cuoc-thi-nam-truoc');
        $old = $this->project($other, 'OLD-1', ['title' => 'Máy lọc nước thông minh']);
        $clean = $this->project($this->competition, 'DA-OK', [], ['explanation_content_pages' => 8]);
        $this->member($clean, 'Người lớn', '2000-01-01', 'leader');
        $a = $this->project($this->competition, 'DA-1', ['title' => 'Máy lọc nước thông minh', 'submitted_by' => 1], ['officer' => ['name' => 'Cán bộ 1'], 'explanation_content_pages' => 14]);
        $b = $this->project($this->competition, 'DA-2', ['title' => 'Máy lọc  nước thông minh!', 'submitted_by' => 2], ['officer' => ['name' => 'Cán bộ 2'], 'additional_info' => ['competition_history' => 'Giải Ba cấp tỉnh 2025']]);
        $minor = $this->project($this->competition, 'DA-3');
        $this->member($minor, 'Học sinh nhỏ', now()->subYears(15)->format('Y-m-d'), 'leader');
        $confirmed = $this->project($this->competition, 'DA-4', [], ['minor_confirmation' => true]);
        $this->member($confirmed, 'Học sinh đã xác nhận', now()->subYears(15)->format('Y-m-d'), 'leader');
        $draft = $this->project($this->competition, 'DA-5', ['status' => 'draft']);
        $this->member($draft, 'Học sinh nháp', now()->subYears(15)->format('Y-m-d'), 'leader');

        app(ProjectFlagScanner::class)->sync($this->competition);
        $types = ProjectFlag::all()->groupBy('project_id')->map(fn ($flags) => $flags->pluck('type')->sort()->values()->all());
        $this->assertEquals([
            $a => ['competed_before', 'page_limit', 'two_officers'],
            $b => ['competed_before', 'two_officers'],
            $minor => ['minor_confirmation'],
        ], $types->all());

        $this->actingAs(User::factory()->create(['is_admin' => true]), 'web');
        $this->get(route('admin.competitions.flags.index', $this->competition))->assertOk()
            ->assertSee('DA-1 — Máy lọc nước thông minh', false)->assertSee('Dự án nộp qua hai đầu mối')
            ->assertSee('Đã kê khai: Giải Ba cấp tỉnh 2025')->assertSee('vượt giới hạn 10 trang')
            ->assertSee('Học sinh nhỏ')->assertSee(route('admin.competitions.projects.show', [$other, $old]), false)
            ->assertSee(route('admin.competitions.projects.show', [$this->competition, $b]), false)
            ->assertDontSee('DA-OK')->assertDontSee('DA-4 —', false)->assertDontSee('DA-5 —', false);
        $this->get(route('admin.competitions.flags.index', [$this->competition, 'type' => 'minor_confirmation']))->assertOk()
            ->assertSee('DA-3 —', false)->assertDontSee('DA-1 —', false);
    }

    public function test_status_changes_keep_history_and_resolved_flags_stay_listed(): void
    {
        $id = $this->project($this->competition, 'DA-9', [], ['explanation_content_pages' => 20]);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin, 'web');
        $this->get(route('admin.competitions.flags.index', $this->competition))->assertOk();
        $flag = ProjectFlag::where('project_id', $id)->firstOrFail();

        $this->patch(route('admin.competitions.flags.update', [$this->competition, $flag]), ['status' => 'cleared'])
            ->assertSessionHasErrors('note');
        $this->patch(route('admin.competitions.flags.update', [$this->competition, $flag]), ['status' => 'checking', 'note' => 'Đang đếm trang'])->assertRedirect();
        $this->patch(route('admin.competitions.flags.update', [$this->competition, $flag]), ['status' => 'cleared', 'note' => 'Khai nhầm, thực tế 9 trang'])->assertRedirect();
        $flag->refresh();
        $this->assertSame(['cleared', $admin->id], [$flag->status, $flag->resolved_by]);
        $this->assertSame(['open', 'checking', 'cleared'], $flag->events()->reorder('id')->pluck('to_status')->all());

        $this->get(route('admin.competitions.flags.index', [$this->competition, 'status' => 'resolved']))->assertOk()
            ->assertSee('DA-9 —', false)->assertSee('Khai nhầm, thực tế 9 trang')->assertSee('Đã xử lý hết cờ (từng bị gắn cờ)');

        // The data is fixed: the flag leaves the list but stays in the "removed" history.
        $table = $this->tables->table($this->competition, 'projects');
        DB::table($table)->where('id', $id)->update(['data' => json_encode(['explanation_content_pages' => 9])]);
        $this->get(route('admin.competitions.flags.index', $this->competition))->assertOk()->assertDontSee('DA-9 —', false);
        $this->get(route('admin.competitions.flags.index', [$this->competition, 'status' => 'removed']))->assertOk()
            ->assertSee('DA-9 —', false)->assertSee('Đã gỡ cờ – dữ liệu đã sửa');
        $this->assertSame(1, ProjectFlag::count());

        // The problem comes back: the flag is reopened.
        DB::table($table)->where('id', $id)->update(['data' => json_encode(['explanation_content_pages' => 30])]);
        app(ProjectFlagScanner::class)->sync($this->competition);
        $this->assertSame('open', $flag->refresh()->status);
        $this->get(route('admin.competitions.flags.index', [$this->competition, 'status' => 'pending']))->assertOk()->assertSee('DA-9 —', false);
    }

    public function test_fixed_data_removes_an_open_flag_from_the_list(): void
    {
        $a = $this->project($this->competition, 'DA-T1', ['title' => 'aaaa', 'submitted_by' => 1]);
        $b = $this->project($this->competition, 'DA-T2', ['title' => 'aaaa', 'submitted_by' => 2]);
        $this->actingAs(User::factory()->create(['is_admin' => true]), 'web');
        $this->get(route('admin.competitions.flags.index', $this->competition))->assertOk()->assertSee('DA-T1 —', false)->assertSee('DA-T2 —', false);

        DB::table($this->tables->table($this->competition, 'projects'))->where('id', $b)->update(['title' => 'Tên mới']);
        $this->get(route('admin.competitions.flags.index', $this->competition))->assertOk()
            ->assertDontSee('DA-T1 —', false)->assertDontSee('DA-T2 —', false)->assertSee('Không có dự án nào bị gắn cờ');
        $flag = ProjectFlag::where('project_id', $a)->firstOrFail();
        $this->assertSame(['cleared', false], [$flag->status, $flag->still_detected]);
        $this->assertSame(ProjectFlagScanner::AUTO_CLEARED, $flag->events()->value('note'));
    }

    public function test_admin_can_flag_a_project_manually(): void
    {
        $id = $this->project($this->competition, 'DA-M');
        $this->actingAs(User::factory()->create(['is_admin' => true]), 'web');
        $this->post(route('admin.competitions.flags.store', $this->competition), ['project' => 'DA-X', 'type' => 'content_review', 'reason' => 'x'])
            ->assertSessionHasErrors('project');
        $this->post(route('admin.competitions.flags.store', $this->competition), ['project' => 'DA-M', 'type' => 'content_review', 'reason' => 'Có phản ánh sao chép'])
            ->assertRedirect();
        $this->assertNotNull($id);
        $this->get(route('admin.competitions.flags.index', $this->competition))->assertOk()
            ->assertSee('DA-M —', false)->assertSee('Nội dung vi phạm pháp luật, sở hữu trí tuệ, tính nguyên gốc')->assertSee('Có phản ánh sao chép')->assertSee('Ban Tổ chức gắn cờ');
    }

    public function test_minor_age_rule(): void
    {
        $this->assertTrue(\App\Support\MinorConfirmation::needed([null, now()->subYears(17)->format('Y-m-d')]));
        $this->assertFalse(\App\Support\MinorConfirmation::needed([now()->subYears(18)->subDay()->format('Y-m-d'), '']));
    }
}
