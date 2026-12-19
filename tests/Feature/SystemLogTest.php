<?php

namespace Tests\Feature;

use App\Models\{Competition, CompetitionAudience, CompetitionCategory, Role, SystemLog, User};
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Nhật ký hệ thống ghi lại thao tác sửa, xóa, đổi trạng thái dự án; chỉ người có quyền mới xem được. */
class SystemLogTest extends TestCase
{
    use RefreshDatabase;

    private Competition $competition;
    private CompetitionTableManager $tables;
    private User $admin;
    private int $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['name' => 'Quản trị A', 'is_admin' => true]);
        $this->competition = Competition::create(['name' => 'Cuộc thi nhật ký', 'slug' => 'cuoc-thi-nhat-ky', 'is_active' => true, 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addMonth()]);
        $audience = CompetitionAudience::create(['competition_id' => $this->competition->id, 'name' => 'THPT']);
        $category = CompetitionCategory::create(['competition_id' => $this->competition->id, 'name' => 'Công nghệ']);
        $this->tables = app(CompetitionTableManager::class);
        $this->tables->provision($this->competition);
        $this->project = DB::table($this->tables->table($this->competition, 'projects'))->insertGetId([
            'code' => 'DA-LOG', 'title' => 'Dự án nhật ký', 'status' => 'submitted', 'audience_id' => $audience->id, 'category_id' => $category->id,
            'data' => json_encode(['leader' => ['name' => 'Trưởng nhóm X']]), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_status_round_and_delete_are_logged_and_listed(): void
    {
        $rounds = DB::table($this->tables->table($this->competition, 'rounds'))->pluck('id', 'name');
        $this->actingAs($this->admin)->patch(route('admin.competitions.projects.status', [$this->competition, $this->project]), ['status' => 'reviewed'])->assertSessionHasNoErrors();
        $this->patch(route('admin.competitions.projects.status', [$this->competition, $this->project]), ['status' => 'reviewed']); // không đổi → không ghi
        $this->patch(route('admin.competitions.projects.round', [$this->competition, $this->project]), ['current_round_id' => $rounds['Vòng chung kết']])->assertSessionHasNoErrors();
        $this->delete(route('admin.competitions.projects.destroy', [$this->competition, $this->project]));

        $logs = SystemLog::orderBy('id')->get();
        $this->assertSame(['status', 'round', 'deleted'], $logs->pluck('action')->all());
        $this->assertSame(['Nộp chính thức', 'Thẩm định'], $logs[0]->changes['Trạng thái']);
        $this->assertSame('Vòng chung kết', $logs[1]->changes['Vòng thi'][1]);
        $this->assertSame('Trưởng nhóm X', $logs[2]->changes['Trưởng nhóm'][0]);
        $this->assertSame(['Quản trị A', 'DA-LOG', 'admin'], [$logs[2]->actor_name, $logs[2]->project_code, $logs[2]->actor_type]);

        $this->get(route('admin.system-logs.index'))->assertOk()
            ->assertSee('Nhật ký hệ thống')->assertSee('Đổi trạng thái: Thẩm định')->assertSee('Xóa dự án')->assertSee('DA-LOG')->assertSee('Quản trị A');
        $this->get(route('admin.system-logs.index', ['action' => 'round']))->assertOk()->assertSee('Đổi vòng thi: Vòng chung kết')->assertDontSee('Đổi trạng thái: Thẩm định');
    }

    public function test_review_decision_is_logged(): void
    {
        DB::table($this->tables->table($this->competition, 'projects'))->where('id', $this->project)->update(['status' => 'reviewed']);
        $this->actingAs($this->admin)->put(route('admin.competitions.reviews.update', [$this->competition, $this->project]), ['decision' => 'invalid', 'reason' => 'Thiếu công văn', 'skip_notify' => 1])->assertSessionHasNoErrors();

        $log = SystemLog::sole();
        $this->assertSame(['review', 'Thẩm định: Không hợp lệ', 'Thiếu công văn'], [$log->action, $log->summary, $log->note]);
        $this->assertSame(['Chưa thẩm định', 'Không hợp lệ'], $log->changes['Kết quả thẩm định']);
    }

    public function test_only_accounts_with_audit_permission_see_the_log(): void
    {
        $staff = User::factory()->create(['is_admin' => false]);
        $role = Role::create(['name' => 'Tin tức', 'slug' => 'tin-tuc-log', 'permissions' => ['news.view']]);
        $staff->roles()->attach($role);
        $this->actingAs($staff)->get(route('admin.system-logs.index'))->assertForbidden();

        $role->update(['permissions' => ['system.audit.view']]);
        $this->actingAs($staff->fresh())->get(route('admin.system-logs.index'))->assertOk();
        $this->get(route('admin.posts.index'))->assertForbidden();
    }
}
