<?php

namespace Tests\Feature;

use App\Models\{Competition, Role, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CompetitionManagementTest extends TestCase
{
    use RefreshDatabase;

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

        $this->post(route('admin.competitions.categories.store',$competition),['name'=>'Công nghệ'])->assertRedirect();
        $this->post(route('admin.competitions.audiences.store',$competition),['name'=>'Sinh viên'])->assertRedirect();
        $this->assertDatabaseHas('competition_categories',['competition_id'=>$competition->id,'name'=>'Công nghệ']);
        $this->assertDatabaseHas('competition_audiences',['competition_id'=>$competition->id,'name'=>'Sinh viên']);
        $this->get('/admin/competitions')->assertOk()->assertSee('Khởi nghiệp sáng tạo 2027');
    }
}
