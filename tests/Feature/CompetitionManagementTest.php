<?php

namespace Tests\Feature;

use App\Models\{Competition, Role, User};
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CompetitionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_project_cleans_its_owned_files_and_preserves_shared_files(): void
    {
        $disk = Storage::fake('public');
        $admin = User::factory()->create(['is_admin' => true]);
        $competition = Competition::create([
            'name' => 'Cuộc thi mẫu', 'slug' => 'cuoc-thi-mau',
            'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addDay(),
        ]);
        $tables = app(CompetitionTableManager::class);
        $tables->provision($competition);
        $projects = DB::table($tables->table($competition, 'projects'));
        $root = 'competitions/'.$competition->id;
        $team = $root.'/teams/team.jpg';
        $image = $root.'/projects/images/project.jpg';
        $shared = $root.'/projects/images/shared.jpg';
        $library = 'media/shared.jpg';
        $project = $projects->insertGetId([
            'code' => 'DA-01', 'title' => 'Dự án cần xóa',
            'data' => json_encode(['team_image' => $team, 'project_images' => [$image, $shared, $library, '/uploads/shared.jpg']]),
        ]);
        $other = $projects->insertGetId([
            'code' => 'DA-02', 'title' => 'Dự án cần giữ',
            'data' => json_encode(['team_image' => $shared]),
        ]);
        $document = $root.'/projects/'.$project.'/report.pdf';
        $letter = $root.'/projects/'.$project.'/registration-letter/letter.pdf';
        $orphan = $root.'/projects/'.$project.'/old.pdf';
        $otherDocument = $root.'/projects/'.$other.'/report.pdf';
        foreach ([$team, $image, $shared, $library, $document, $letter, $orphan, $otherDocument] as $path) {
            $disk->put($path, 'test');
        }
        $documentsTable = $tables->table($competition, 'documents');
        DB::table($documentsTable)->insert([
            ['project_id' => $project, 'name' => 'report.pdf', 'path' => $document],
            ['project_id' => $project, 'name' => 'letter.pdf', 'path' => $letter],
        ]);

        $this->actingAs($admin)->delete(route('admin.competitions.projects.destroy', [$competition, $project]))
            ->assertRedirect(route('admin.competitions.projects.index', $competition))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing($tables->table($competition, 'projects'), ['id' => $project]);
        $this->assertDatabaseMissing($documentsTable, ['project_id' => $project]);
        $disk->assertMissing([$team, $image, $document, $letter, $orphan]);
        $disk->assertExists([$otherDocument, $shared, $library]);
    }

    public function test_authorized_user_can_create_and_configure_a_competition(): void
    {
        Storage::fake('public');
        $role=Role::create(['name'=>'Quản lý cuộc thi','slug'=>'quan-ly-cuoc-thi','permissions'=>['submissions.rounds.manage']]);
        $user=User::factory()->create(['is_admin'=>false]);
        $user->roles()->attach($role);

        $response=$this->actingAs($user)->post('/admin/competitions',[
            'name'=>'Khởi nghiệp sáng tạo 2027',
            'description'=>'Cuộc thi thử nghiệm',
            'submission_starts_at'=>'2027-01-01 08:00:00',
            'submission_ends_at'=>'2027-03-01 17:00:00',
            'image'=>UploadedFile::fake()->image('competition.jpg'),
            'is_active'=>1,
        ]);
        $response->assertSessionHasNoErrors();
        $competition=Competition::firstOrFail();
        $response->assertRedirect(route('admin.competitions.show',$competition));
        $this->assertTrue(Schema::hasTable("competition_{$competition->id}_projects"));
        $this->assertTrue(Schema::hasTable("competition_{$competition->id}_scores"));
        $this->assertNotNull($competition->fresh()->tables_provisioned_at);
        $this->assertSame(['Vòng cơ sở','Vòng bán kết','Vòng chung kết'],DB::table("competition_{$competition->id}_rounds")->orderBy('sort_order')->pluck('name')->all());

        $this->post(route('admin.competitions.categories.store',$competition),['name'=>'Công nghệ'])->assertRedirect();
        $this->post(route('admin.competitions.audiences.store',$competition),['name'=>'Sinh viên'])->assertRedirect();
        $this->assertDatabaseHas('competition_categories',['competition_id'=>$competition->id,'name'=>'Công nghệ']);
        $this->assertDatabaseHas('competition_audiences',['competition_id'=>$competition->id,'name'=>'Sinh viên']);
        $audience = $competition->audiences()->create(['name' => 'Khối THPT']);
        $quotaUrl = route('admin.competitions.audiences.quota', [$competition, $audience]);
        $this->patch($quotaUrl, ['project_limit' => 5, 'extended_project_limit' => 4])
            ->assertSessionHasErrors('extended_project_limit');
        $this->patch($quotaUrl, ['project_limit' => 5, 'extended_project_limit' => 8])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('competition_audiences', [
            'id' => $audience->id, 'project_limit' => 5, 'extended_project_limit' => 8,
        ]);
        $this->get(route('admin.competitions.show', $competition))->assertOk()->assertSee('Lưu hạn mức');
        $this->get('/admin/competitions')->assertOk()->assertSee('Khởi nghiệp sáng tạo 2027');
    }
}
