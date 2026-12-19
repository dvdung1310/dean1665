<?php

namespace Tests\Feature;

use App\Models\{Competition, Submitter};
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Storage};
use Tests\TestCase;

class SubmitterProjectDeleteTest extends TestCase
{
    use RefreshDatabase;

    private Competition $competition;
    private Submitter $owner;
    private string $projects;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->competition = Competition::create(['name' => 'Cuộc thi xóa', 'slug' => 'cuoc-thi-xoa', 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addDay(), 'is_active' => true]);
        $tables = app(CompetitionTableManager::class);
        $tables->provision($this->competition);
        $pdo = DB::connection()->getPdo();
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
        }
        $this->projects = $tables->table($this->competition, 'projects');
        $this->owner = Submitter::create(['name' => 'Chủ dự án', 'email' => 'owner@example.com', 'phone' => '0912345678', 'password' => '0912345678']);
    }

    private function project(string $status, ?int $owner = null, ?string $teamImage = null): int
    {
        return DB::table($this->projects)->insertGetId(['code' => 'DA-'.uniqid(), 'title' => 'Dự án '.$status, 'status' => $status, 'submitted_by' => $owner ?? $this->owner->id, 'data' => json_encode(['team_image' => $teamImage]), 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_draft_and_submitted_projects_are_deleted_with_every_file(): void
    {
        $disk = Storage::disk('public');
        $documents = app(CompetitionTableManager::class)->table($this->competition, 'documents');
        $base = "competitions/{$this->competition->id}";
        foreach (['draft', 'submitted'] as $status) {
            $team = "{$base}/teams/{$status}.jpg";
            $id = $this->project($status, null, $team);
            $dir = "{$base}/projects/{$id}";
            $files = [$team, "{$dir}/thuyet-minh.docx", "{$dir}/video.mp4", "{$dir}/minh-chung.pdf", "{$dir}/registration-letter/cong-van.pdf", "{$dir}/file-mo-coi.jpg"];
            foreach ($files as $file) $disk->put($file, 'x');
            foreach (array_slice($files, 1, 4) as $file) {
                DB::table($documents)->insert(['project_id' => $id, 'name' => basename($file), 'path' => $file, 'disk' => 'public', 'created_at' => now(), 'updated_at' => now()]);
            }

            $this->actingAs($this->owner, 'submitter')->delete(route('portal.destroy', [$this->competition, $id]))
                ->assertRedirect(route('portal.projects'))->assertSessionHas('success');

            $this->assertDatabaseMissing($this->projects, ['id' => $id]);
            $this->assertDatabaseMissing($documents, ['project_id' => $id]);
            $disk->assertMissing($files);
            $this->assertFalse($disk->directoryExists($dir));
        }
    }

    public function test_team_image_shared_with_another_project_is_kept(): void
    {
        $shared = "competitions/{$this->competition->id}/teams/shared.jpg";
        Storage::disk('public')->put($shared, 'x');
        $id = $this->project('draft', null, $shared);
        $this->project('submitted', null, $shared);
        $this->actingAs($this->owner, 'submitter')->delete(route('portal.destroy', [$this->competition, $id]));
        Storage::disk('public')->assertExists($shared);
    }

    public function test_reviewed_project_cannot_be_deleted(): void
    {
        $id = $this->project('reviewed');
        $this->actingAs($this->owner, 'submitter')->delete(route('portal.destroy', [$this->competition, $id]))
            ->assertRedirect(route('portal.projects'))->assertSessionHas('error');
        $this->assertDatabaseHas($this->projects, ['id' => $id]);
    }

    public function test_cannot_delete_another_submitters_project(): void
    {
        $other = Submitter::create(['name' => 'Người khác', 'email' => 'other@example.com', 'phone' => '0987654321', 'password' => '0987654321']);
        $id = $this->project('draft', $other->id);
        $this->actingAs($this->owner, 'submitter')->delete(route('portal.destroy', [$this->competition, $id]))->assertNotFound();
        $this->assertDatabaseHas($this->projects, ['id' => $id]);
    }

    public function test_project_list_renders_as_table_with_delete_only_for_allowed_statuses(): void
    {
        $draft = $this->project('draft');
        $reviewed = $this->project('reviewed');
        $this->actingAs($this->owner, 'submitter')->get(route('portal.projects'))->assertOk()
            ->assertSee('pt-table', false)
            ->assertSee('action="'.route('portal.destroy', [$this->competition, $draft]).'"', false)
            ->assertDontSee('action="'.route('portal.destroy', [$this->competition, $reviewed]).'"', false);
    }
}
