<?php

namespace Tests\Feature;

use App\Models\{Competition, Role, User};
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CompetitionStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_feature_groups_grant_only_selected_competition_sections(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $account = User::factory()->create(['is_admin' => false]);
        $tables = app(CompetitionTableManager::class);
        $allowed = $this->competition('SVS-2027-scope', $tables);
        $restricted = $this->competition('Cuoc-thi-rieng-biet', $tables);
        $scope = 'competition.'.$allowed->id.'.';

        $this->actingAs($admin)->get(route('admin.roles.create'))->assertOk()
            ->assertSeeInOrder(['Xem tổng quan', 'Xem danh mục hình ảnh', 'Tạo cuộc thi mới', $allowed->name])
            ->assertSeeInOrder(array_map(
                fn ($feature) => 'value="'.$scope.$feature.'"',
                ['statistics', 'projects', 'scoring', 'criteria', 'judges', 'configuration']
            ), false);

        $this->post(route('admin.roles.store'), [
            'name' => 'Chỉ xem thống kê SVS',
            'slug' => 'thong-ke-svs',
            'permissions' => ['dashboard.view', 'competitions.list', 'gallery.view', $scope.'statistics'],
        ])->assertRedirect(route('admin.roles.index'));
        $account->roles()->attach(Role::where('slug', 'thong-ke-svs')->sole());

        $this->post(route('admin.roles.store'), [
            'name' => 'Cuộc thi không tồn tại',
            'permissions' => ['competition.99999999.statistics'],
        ])->assertSessionHasErrors('permissions.0');

        $newCompetition = $this->competition('Cuoc-thi-moi-sau-phan-quyen', $tables);
        $this->get(route('admin.roles.create'))->assertOk()->assertSee($newCompetition->name)
            ->assertSee('value="competition.'.$newCompetition->id.'.configuration"', false);

        $this->actingAs($account)->get(route('admin.competitions.index'))->assertOk()
            ->assertSee($allowed->name)
            ->assertDontSee($restricted->name)
            ->assertDontSee($newCompetition->name);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee($allowed->name)
            ->assertDontSee($restricted->name)->assertDontSee($newCompetition->name);
        $this->get(route('admin.competitions.statistics', $allowed))->assertOk()
            ->assertDontSee('data-stat-count="scored"', false)
            ->assertDontSee(route('admin.competitions.projects.index', $allowed));
        $this->get(route('admin.competitions.statistics', $restricted))->assertForbidden();
        $this->get(route('admin.competitions.statistics', $newCompetition))->assertForbidden();
        foreach (['projects.index', 'criteria.index', 'judges.index', 'scoring.index', 'show', 'edit'] as $page) {
            $this->get(route('admin.competitions.'.$page, $allowed))->assertForbidden();
        }
        $this->post(route('admin.competitions.categories.store', $allowed), ['name' => 'Không được thêm'])
            ->assertForbidden();
        $this->get(route('admin.gallery-categories.index'))->assertOk();
        $this->get(route('admin.gallery-categories.create'))->assertForbidden();
        $this->get(route('admin.honors.index'))->assertForbidden();
        $this->get(route('admin.banners.index'))->assertForbidden();
    }

    public function test_statistics_respect_competition_filters_and_score_permissions(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $viewer = User::factory()->create(['is_admin' => false]);
        $viewer->roles()->attach(Role::create([
            'name' => 'Xem dự án', 'slug' => 'xem-du-an', 'permissions' => ['submissions.projects.view'],
        ]));
        $tables = app(CompetitionTableManager::class);
        $competition = $this->competition('thong-ke-du-an', $tables);
        $other = $this->competition('cuoc-thi-khac', $tables);
        $category = $competition->categories()->create(['name' => 'Công nghệ']);
        $audience = $competition->audiences()->create(['name' => 'Sinh viên']);
        $rounds = DB::table($tables->table($competition, 'rounds'))->orderBy('id')->pluck('id');
        $projects = DB::table($tables->table($competition, 'projects'));
        $fields = ['category_id' => $category->id, 'audience_id' => $audience->id, 'current_round_id' => $rounds[0]];
        $project = $projects->insertGetId($fields + [
            'code' => 'DA-01', 'title' => 'Hồ sơ cuối ngày', 'status' => 'submitted', 'submitted_at' => '2026-11-30 23:59:59',
        ]);
        $projects->insert([
            $fields + ['code' => 'DA-02', 'title' => 'Hồ sơ ẩn', 'status' => 'hidden', 'submitted_at' => '2026-11-30 10:00:00'],
            $fields + ['code' => 'DA-03', 'title' => 'Hồ sơ ngoài ngày lọc', 'status' => 'submitted', 'submitted_at' => '2026-12-01 00:00:00'],
        ]);
        DB::table($tables->table($other, 'projects'))->insert([
            'code' => 'KHAC-01', 'title' => 'Hồ sơ cuộc thi khác', 'status' => 'submitted', 'submitted_at' => '2026-11-30 12:00:00',
        ]);
        $judges = DB::table($tables->table($competition, 'judges'));
        $judge = $judges->insertGetId(['name' => 'Giám khảo A', 'year' => 2026]);
        $secondJudge = $judges->insertGetId(['name' => 'Giám khảo B', 'year' => 2026]);
        DB::table($tables->table($competition, 'scores'))->insert([
            ['project_id' => $project, 'round_id' => $rounds[0], 'judge_id' => $judge, 'total_score' => 0],
            ['project_id' => $project, 'round_id' => $rounds[0], 'judge_id' => $secondJudge, 'total_score' => 85],
        ]);
        $url = route('admin.competitions.statistics', $competition);
        $filtered = route('admin.competitions.statistics', ['competition' => $competition] + $fields + [
            'from' => '2026-11-30', 'to' => '2026-11-30', 'status' => 'submitted',
        ]);

        $this->actingAs($admin)->get($url)->assertOk()
            ->assertViewHas('total', 3)
            ->assertViewHas('scored', 1);
        $this->get($filtered)->assertOk()
            ->assertViewHas('total', 1)
            ->assertViewHas('scored', 1)
            ->assertViewHas('timeline', fn ($timeline) => $timeline->sum('count') === 1)
            ->assertSee('Công nghệ')
            ->assertSee('Bỏ lọc theo ngày nộp');
        $this->get(route('admin.competitions.statistics', ['competition' => $competition, 'status' => 'draft']))
            ->assertOk()->assertSee('Không có hồ sơ khớp bộ lọc');

        $this->actingAs($viewer)->get($filtered)->assertOk()
            ->assertViewHas('total', 1)
            ->assertDontSee('data-stat-count="scored"', false);

        $viewer->roles()->sync([Role::create([
            'name' => 'Tin tức', 'slug' => 'tin-tuc', 'permissions' => ['news.view'],
        ])->id]);
        $this->actingAs($viewer->fresh())->get($url)->assertForbidden();
    }

    private function competition(string $slug, CompetitionTableManager $tables): Competition
    {
        $competition = Competition::create([
            'name' => $slug,
            'slug' => $slug,
            'submission_starts_at' => now()->subMonth(),
            'submission_ends_at' => now()->addMonth(),
            'is_active' => true,
        ]);
        $tables->provision($competition);

        return $competition;
    }
}
