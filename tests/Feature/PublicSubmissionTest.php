<?php
namespace Tests\Feature;
use App\Models\{Competition,CompetitionAudience,CompetitionCategory,Submitter};use App\Services\CompetitionTableManager;use Illuminate\Foundation\Testing\RefreshDatabase;use Illuminate\Http\UploadedFile;use Illuminate\Support\Facades\{DB,Storage};use Illuminate\Support\Str;use Tests\TestCase;
class PublicSubmissionTest extends TestCase
{
 use RefreshDatabase;
 public function test_officer_check_accepts_an_existing_email_with_the_same_phone():void{
  Submitter::create(['name'=>'Cán bộ A','email'=>'officer@example.com','phone'=>'0912345678','password'=>'0912345678']);
  $this->postJson(route('submissions.check-officer'),['email'=>'OFFICER@example.com','phone'=>'0912345678'])->assertOk()->assertJson(['valid'=>true,'existing'=>true]);
 }
 public function test_officer_check_rejects_an_existing_email_with_a_different_phone():void{
  Submitter::create(['name'=>'Cán bộ A','email'=>'officer@example.com','phone'=>'0912345678','password'=>'0912345678']);
  $this->postJson(route('submissions.check-officer'),['email'=>'officer@example.com','phone'=>'0999999999'])->assertStatus(422)->assertJson(['valid'=>false,'field'=>'officer_phone']);
 }
 public function test_representative_can_submit_and_login_to_view_project():void{
  Storage::fake('public');Storage::fake('local');$c=Competition::create(['name'=>'Cuộc thi 2027','slug'=>'cuoc-thi-2027','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addDay(),'is_active'=>true]);app(CompetitionTableManager::class)->provision($c);$cat=$c->categories()->create(['name'=>'Công nghệ']);$aud=$c->audiences()->create(['name'=>'Sinh viên']);
  $team=$this->uploadToken('team_image',UploadedFile::fake()->image('team.jpg'));$projectImage=$this->uploadToken('project_image',UploadedFile::fake()->image('project.jpg'));$document=$this->uploadToken('document',UploadedFile::fake()->create('hoso.pdf',100,'application/pdf'));
  $response=$this->post(route('submissions.store',$c),['officer_name'=>'Nguyễn Văn A','officer_position'=>'Giảng viên','officer_unit'=>'Trường A','officer_phone'=>'0912345678','officer_email'=>'a@example.com','leader_name'=>'Trần B','leader_school'=>'Trường A','leader_phone'=>'0987654321','leader_email'=>'b@example.com','leader_class'=>'12A','team_image_token'=>$team,'project_title'=>'Dự án xanh','category_id'=>$cat->id,'audience_id'=>$aud->id,'idea'=>'Một ý tưởng sáng tạo','description'=>'Mô tả đầy đủ dự án','project_image_tokens'=>[$projectImage],'document_tokens'=>[$document]]);
  $response->assertRedirect(route('portal.projects'));$this->assertDatabaseHas('submitters',['email'=>'a@example.com','position'=>'Giảng viên','unit'=>'Trường A']);$this->assertEquals('Dự án xanh',DB::table($c->table_prefix.'projects')->value('title'));$this->assertEquals(1,DB::table($c->table_prefix.'documents')->count());$this->get(route('portal.projects'))->assertOk()->assertSee('Dự án xanh');$this->get(route('submissions.create',$c))->assertOk()->assertSee('0912345678');
 }
 private function uploadToken(string $kind,UploadedFile $file):string{
  $response=$this->postJson(route('submissions.upload'),['upload_id'=>(string)Str::uuid(),'chunk'=>$file,'chunk_index'=>0,'total_chunks'=>1,'file_name'=>$file->getClientOriginalName(),'file_size'=>$file->getSize(),'mime_type'=>$file->getMimeType(),'kind'=>$kind]);
  $response->assertOk()->assertJson(['complete'=>true]);return $response->json('token');
 }
}
