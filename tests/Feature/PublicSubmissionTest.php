<?php
namespace Tests\Feature;
use App\Models\{Competition,CompetitionAudience,CompetitionCategory,Submitter};use App\Services\CompetitionTableManager;use Illuminate\Foundation\Testing\RefreshDatabase;use Illuminate\Http\UploadedFile;use Illuminate\Support\Facades\{DB,Storage};use Illuminate\Support\Str;use Tests\TestCase;
class PublicSubmissionTest extends TestCase
{
 use RefreshDatabase;
 public function test_submission_image_upload_rejects_ico_and_disguised_files(): void
 {
  $disk = Storage::fake('local');
  foreach (['favicon.ico', 'fake.png'] as $name) {
   $file = UploadedFile::fake()->createWithContent($name, 'not an image');
   $this->postJson(route('submissions.upload'), [
    'upload_id' => (string) Str::uuid(), 'chunk' => $file, 'chunk_index' => 0, 'total_chunks' => 1,
    'file_name' => $name, 'file_size' => $file->getSize(), 'mime_type' => 'image/png', 'kind' => 'team_image',
   ])->assertUnprocessable();
  }
  $this->assertSame([], $disk->allFiles('temporary'));
 }
 public function test_submission_assistant_uses_the_public_guide_and_handles_ai_responses(): void
 {
  \Illuminate\Support\Facades\Http::preventStrayRequests();
  config(['services.openai.key' => null]);
  $openCompetition = Competition::create([
   'name' => 'Cuộc thi mở', 'slug' => 'cuoc-thi-mo', 'is_active' => true,
   'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addDay(),
  ]);
  Competition::create([
   'name' => 'Cuộc thi ẩn', 'slug' => 'cuoc-thi-an', 'is_active' => false,
   'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addDay(),
  ]);
  $this->get(route('submissions.index'))->assertOk()->assertSee('Trợ lý Dean1665');
  $url = route('submission-assistant.ask');
  $guide = $this->postJson($url, ['question' => 'Hạn nộp là khi nào?'])
   ->assertOk()->assertJsonPath('mode', 'guide')->json('answer');
  $this->assertStringContainsString('Cuộc thi mở', $guide);
  $this->assertStringNotContainsString('Cuộc thi ẩn', $guide);
  $this->postJson($url, ['question' => ''])->assertUnprocessable();

  config(['services.openai.key' => 'test-key']);
  \Illuminate\Support\Facades\Http::fake(['api.openai.com/*' => \Illuminate\Support\Facades\Http::response([
   'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => 'Hãy mở trang Nộp bài.']]]],
  ])]);
  $this->postJson($url, ['question' => 'Hạn nộp bài?'])->assertOk()->assertJsonPath(
   'answer', 'Hạn nộp hồ sơ của Cuộc thi mở là '.$openCompetition->submission_ends_at->format('d/m/Y H:i').' (giờ Việt Nam).'
  );
  \Illuminate\Support\Facades\Http::assertNothingSent();
  $this->postJson($url, ['question' => 'Nộp bài thế nào?'])
   ->assertOk()->assertJson(['mode' => 'ai', 'answer' => 'Hãy mở trang Nộp bài.']);
  \Illuminate\Support\Facades\Http::assertSent(fn ($request) => $request['store'] === false
   && str_contains($request['instructions'], 'Cuộc thi mở'));
 }
 public function test_officer_check_accepts_an_existing_email_with_the_same_phone():void{
  Submitter::create(['name'=>'Cán bộ A','email'=>'officer@example.com','phone'=>'0912345678','password'=>'0912345678']);
  $this->postJson(route('submissions.check-officer'),['email'=>'OFFICER@example.com','phone'=>'0912345678'])->assertOk()->assertJson(['valid'=>true,'existing'=>true]);
 }
 public function test_officer_check_rejects_an_existing_email_with_a_different_phone():void{
  Submitter::create(['name'=>'Cán bộ A','email'=>'officer@example.com','phone'=>'0912345678','password'=>'0912345678']);
  $this->postJson(route('submissions.check-officer'),['email'=>'officer@example.com','phone'=>'0999999999'])->assertStatus(422)->assertJson(['valid'=>false,'field'=>'officer_phone']);
 }
 public function test_representative_can_submit_and_login_to_view_project():void{
  Storage::fake('public');Storage::fake('local');$c=Competition::create(['name'=>'Cuộc thi 2027','slug'=>'cuoc-thi-2027','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addDay(),'is_active'=>true]);app(CompetitionTableManager::class)->provision($c);$this->restoreTransactionAfterProvisioning();$cat=$c->categories()->create(['name'=>'Công nghệ']);$aud=$c->audiences()->create(['name'=>'Sinh viên']);$province=$c->institutions()->create(['name'=>'Sở Tỉnh A','quota_group'=>'school']);
  $pdf=fn($name)=>UploadedFile::fake()->createWithContent($name,"%PDF-1.4\n%%EOF");
  $team=$this->uploadToken('team_image',UploadedFile::fake()->image('team.jpg'));$document=$this->uploadToken('evidence',$pdf('hoso.pdf'));
  $explanation=$this->uploadToken('explanation',$pdf('thuyet-minh.pdf'));
  $video=$this->uploadToken('video',UploadedFile::fake()->createWithContent('video.mp4',hex2bin('000000186674797069736f6d0000000069736f6d6d703431')));
  $submission = ['status'=>'submitted','officer_name'=>'Nguyễn Văn A','officer_position'=>'Giảng viên','officer_unit'=>'Trường A','officer_phone'=>'0912345678','officer_email'=>'a@example.com','leader_name'=>'Trần B','leader_school'=>'Trường A','leader_phone'=>'0987654321','leader_email'=>'b@example.com','leader_class'=>'12A','team_image_token'=>$team,'project_title'=>'Dự án xanh','category_id'=>$cat->id,'audience_id'=>$aud->id,'province_id'=>$province->id,'idea'=>'Một ý tưởng sáng tạo','description'=>'Mô tả đầy đủ dự án','evidence_tokens'=>[$document],'explanation_token'=>$explanation,'video_token'=>$video,'explanation_content_pages'=>12,'explanation_pages_confirmed'=>'1'];
  $url = route('submissions.store', $c);
  $this->post($url, $submission)->assertSessionHasErrors('registration_letter_token');
  $this->assertDatabaseCount($c->table_prefix.'projects', 0);
  $letter = $this->uploadToken('registration_letter', UploadedFile::fake()->createWithContent('cong-van-ban-dau.pdf', "%PDF-1.4\n%%EOF"));
  $mentor = ['name' => 'Nguyễn Minh An', 'unit' => 'Trường A', 'role' => 'Hướng dẫn chuyên môn'];
  $response = $this->post($url, $submission + [
   'registration_letter_token' => $letter,
   'mentors' => [$mentor, ['name' => '', 'unit' => '', 'role' => '']],
  ]);
  $response->assertRedirect(route('portal.projects'));$this->assertDatabaseHas('submitters',['email'=>'a@example.com','position'=>'Giảng viên','unit'=>'Trường A']);$this->assertEquals('Dự án xanh',DB::table($c->table_prefix.'projects')->value('title'));$this->assertEquals(4,DB::table($c->table_prefix.'documents')->count());$this->get(route('portal.projects'))->assertOk()->assertSee('Dự án xanh');$this->get(route('submissions.create',$c))->assertOk()->assertSee('0912345678');
  $project = DB::table($c->table_prefix.'projects')->first();
  $legacyImage="competitions/{$c->id}/projects/images/legacy.jpg";
  Storage::disk('public')->put($legacyImage,'legacy image');
  $legacyData=json_decode($project->data,true);$legacyData['project_images']=[$legacyImage];
  DB::table($c->table_prefix.'projects')->where('id',$project->id)->update(['data'=>json_encode($legacyData)]);
  $project->data=json_encode($legacyData);
  $updateUrl = route('portal.registration-letter.update', [$c, $project->id]);
  $showUrl = route('portal.show', [$c, $project->id]);
  $editUrl = route('portal.edit', [$c, $project->id]);
  $saveUrl = route('portal.update', [$c, $project->id]);
  $changes = [
   'status'=>'submitted','title' => 'Dự án xanh cập nhật', 'category_id' => $cat->id, 'audience_id' => $aud->id, 'province_id' => $province->id,
   'idea' => 'Ý tưởng mới', 'description' => 'Mô tả mới','explanation_content_pages'=>12,'explanation_pages_confirmed'=>'1',
  ];
  $this->assertEquals([$mentor], json_decode($project->data, true)['mentors']);
  $this->get($showUrl)->assertOk()->assertSee($mentor['name'])->assertSee($mentor['role']);
  $this->put($saveUrl, $changes + ['mentors' => [$mentor, $mentor, $mentor]])->assertSessionHasErrors('mentors');
  $this->put($saveUrl, $changes + ['mentors' => [['name' => $mentor['name']]]])
   ->assertSessionHasErrors(['mentors.0.unit', 'mentors.0.role']);
  $this->get(route('portal.projects'))->assertOk()->assertSee($editUrl);
  $this->get($editUrl)->assertOk()->assertSee('Dự án xanh')->assertSee($mentor['name'])->assertDontSee('name="officer[', false);
  $this->put($saveUrl, $changes)->assertRedirect($showUrl)->assertSessionHasNoErrors();
  $this->assertDatabaseHas($c->table_prefix.'projects', ['id' => $project->id, 'title' => $changes['title']]);
  $original = json_decode($project->data, true);
  $teamImageUrl = route('portal.team-image', [$c, $project->id], false);
  $this->get($editUrl)->assertOk()->assertSee($teamImageUrl);
  $this->get($teamImageUrl)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
  $oldDocument = DB::table($c->table_prefix.'documents')->where('name', 'Minh chứng bổ sung - hoso.pdf')->first();
  $newDocument = $this->uploadToken('evidence', $pdf('tai-lieu-moi.pdf'));
  $newTeam = $this->uploadToken('team_image', UploadedFile::fake()->image('doi-thi-moi.png'));
  $newLetter = $this->uploadToken('registration_letter', UploadedFile::fake()->createWithContent('cong-van-trang-sua.pdf', "%PDF-1.4\n%%EOF"));
  $secondMentor = ['name' => 'Trần Bình Minh', 'unit' => 'Trường B', 'role' => 'Hướng dẫn kỹ thuật'];
  $this->put($saveUrl, $changes + [
   'officer' => array_replace($original['officer'], ['position' => 'Điều phối viên']),
   'leader' => array_replace($original['leader'], ['name' => 'Trần Bình']),
   'edit_members' => '1', 'members' => [['name' => 'Nguyễn C']],
   'mentors' => [$mentor, $secondMentor],
   'remove_documents' => [$oldDocument->id], 'evidence_tokens' => [$newDocument],
   'remove_team_image' => '1', 'team_image_token' => $newTeam, 'registration_letter_token' => $newLetter,
  ])->assertRedirect($showUrl)->assertSessionHasNoErrors();
  $this->assertDatabaseHas($c->table_prefix.'members', ['project_id' => $project->id, 'name' => 'Trần Bình', 'role' => 'leader']);
  $this->assertDatabaseHas($c->table_prefix.'members', ['project_id' => $project->id, 'name' => 'Nguyễn C', 'role' => 'member']);
  $this->assertDatabaseHas($c->table_prefix.'documents', ['project_id' => $project->id, 'name' => 'Minh chứng bổ sung - tai-lieu-moi.pdf']);
  Storage::disk('public')->assertMissing($oldDocument->path);
  Storage::disk('public')->assertExists($original['project_images'][0]);
  $updated = json_decode(DB::table($c->table_prefix.'projects')->where('id', $project->id)->value('data'), true);
  $this->assertEquals([$mentor, $secondMentor], $updated['mentors']);
  $this->assertSame($original['project_images'],$updated['project_images']);
  Storage::disk('public')->assertMissing($original['team_image']);
  Storage::disk('public')->assertExists($updated['team_image']);
  $this->get($teamImageUrl)->assertOk()->assertHeader('Content-Type', 'image/png');
  $this->get($showUrl)->assertOk()->assertSee('cong-van-trang-sua.pdf');
  $this->assertSame($original['officer'], $updated['officer']);
  $this->travel(2)->days();
  $this->get(route('portal.projects'))->assertOk()->assertDontSee($editUrl);
  $this->get($editUrl)->assertForbidden();
  $this->put($saveUrl, $changes)->assertForbidden();
  $this->put($updateUrl)->assertForbidden();
  $this->travelBack();
  $this->from($showUrl)->put($updateUrl, [
   'registration_letter' => UploadedFile::fake()->createWithContent('cong-van.pdf', "%PDF-1.4\n%%EOF"),
  ])->assertRedirect($showUrl)->assertSessionHasNoErrors();
  $this->get($showUrl)->assertOk()->assertSee('cong-van.pdf');
  $oldLetter = DB::table($c->table_prefix.'documents')->where('name', 'like', '%cong-van.pdf')->first();
  Storage::disk('public')->assertExists($oldLetter->path);

  $this->from($showUrl)->put($updateUrl, [
   'registration_letter' => UploadedFile::fake()->createWithContent('cong-van-moi.pdf', "%PDF-1.4\n%%EOF"),
  ])->assertRedirect($showUrl)->assertSessionHasNoErrors();
  Storage::disk('public')->assertMissing($oldLetter->path);
  $this->assertEquals(4, DB::table($c->table_prefix.'documents')->count());
  $this->get($showUrl)->assertOk()->assertSee('cong-van-moi.pdf');

  $admin = \App\Models\User::factory()->create(['is_admin'=>false]);
  $role = \App\Models\Role::create(['name'=>'Quản lý hồ sơ','slug'=>'quan-ly-ho-so','permissions'=>['submissions.rounds.manage']]);
  $admin->roles()->attach($role);
  $this->actingAs($admin, 'web');
  $this->get(route('admin.competitions.projects.show', [$c, $project->id]))
   ->assertOk()->assertSee('cong-van-moi.pdf')->assertSee($secondMentor['name'])->assertDontSee('Thay công văn');
  $this->get(route('admin.competitions.projects.edit', [$c, $project->id]))
   ->assertOk()->assertSee('Thay công văn')->assertSee('Xóa công văn');
  $adminShow = route('admin.competitions.projects.show', [$c, $project->id]);
  $this->actingAs($admin, 'web');
   $adminUpdate = route('admin.competitions.projects.update', [$c, $project->id]);
   $adminFields = [
    'title' => $changes['title'], 'category_id' => $cat->id, 'audience_id' => $aud->id,
    'current_round_id' => $project->current_round_id, 'status' => 'submitted',
    'officer_name' => 'Nguyễn Văn A', 'leader_name' => 'Trần Bình',
    'keep_document_ids' => DB::table($c->table_prefix.'documents')->pluck('id')->all(),
   ];
   $this->put($adminUpdate, $adminFields + ['project_image_urls' => '/uploads/../index.php'])
    ->assertSessionHasErrors('project_image_urls');
   $this->put($adminUpdate, $adminFields)->assertSessionHasNoErrors()->assertRedirect($adminShow);
   $saved = json_decode(DB::table($c->table_prefix.'projects')->where('id', $project->id)->value('data'), true);
   $this->assertSame([$legacyImage], $saved['project_images']);
   $school = $c->audiences()->create(['name' => 'Học sinh THCS và THPT']);
   $institution = $c->institutions()->create(['name' => 'Sở Giáo dục và Đào tạo mẫu']);
   $schoolFields = array_replace($adminFields, ['audience_id' => $school->id]);
   $this->put($adminUpdate, $schoolFields)->assertSessionHasErrors('institution_id');
   $this->put($adminUpdate, $schoolFields + ['institution_id' => $institution->id])
    ->assertSessionHasNoErrors()->assertRedirect($adminShow);
   $this->get(route('admin.competitions.projects.edit', [$c, $project->id]))
    ->assertOk()->assertSee('name="institution_id"', false)->assertSee($institution->name);
   $this->get($adminShow)->assertOk()->assertSee($institution->name);
   $this->put($adminUpdate, $adminFields)->assertRedirect($adminShow);
   $saved = json_decode(DB::table($c->table_prefix.'projects')->where('id', $project->id)->value('data'), true);
   $this->assertNull($saved['institution']);
   Storage::disk('public')->assertExists($legacyImage);
 }
 public function test_submission_quota_is_separate_by_unit_and_school_level(): void
 {
  $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
  $competition = Competition::create([
   'name' => 'Kiểm tra hạn mức', 'slug' => 'kiem-tra-han-muc', 'is_active' => true,
   'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addDay(),
  ]);
  $tables = app(CompetitionTableManager::class);
  $tables->provision($competition);
  $this->restoreTransactionAfterProvisioning();
  $category = $competition->categories()->create(['name' => 'Công nghệ']);
  $middle = $competition->audiences()->create(['name' => 'Khối THCS', 'project_limit' => 5, 'extended_project_limit' => 8]);
  $high = $competition->audiences()->create(['name' => 'Khối THPT', 'project_limit' => 5, 'extended_project_limit' => 8]);
  $university = $competition->audiences()->create(['name' => 'Khối GDĐH', 'project_limit' => 5]);
  $regular = $competition->institutions()->create(['name' => 'Sở tỉnh A']);
  $extended = $competition->institutions()->create(['name' => 'Sở Hà Nội', 'quota_group' => 'school_extended']);
  $campus = $competition->institutions()->create(['name' => 'Đại học A', 'quota_group' => 'university']);
  $projects = DB::table($tables->table($competition, 'projects'));
  $insert = function ($audience, array $data, int $count) use ($projects, $category) {
   for ($i = 0; $i < $count; $i++) {
    $projects->insert([
     'title' => 'Dự án đã nộp', 'code' => (string) Str::uuid(), 'audience_id' => $audience->id,
     'category_id' => $category->id, 'status' => 'submitted', 'data' => json_encode($data),
    ]);
   }
  };
  $insert($middle, ['institution' => ['id' => $regular->id]], 5);
  $insert($middle, ['institution' => ['id' => $extended->id]], 7);
  $insert($university, ['officer' => ['unit' => 'DAI HOC A']], 5);

  $url = route('submissions.store', $competition);
  $submit = fn ($audience, $institution) => $this->post($url, [
   'status' => 'submitted',
   'officer_name' => 'Nguyễn A', 'officer_position' => 'Giáo viên', 'officer_unit' => 'Đơn vị A',
   'officer_phone' => '0912345678', 'officer_email' => 'officer@example.com',
   'leader_name' => 'Trần B', 'leader_school' => 'Trường A', 'leader_phone' => '0987654321',
   'leader_email' => 'leader@example.com', 'leader_class' => '12A',
   'project_title' => 'Dự án mới', 'idea' => 'Ý tưởng', 'description' => 'Mô tả',
   'category_id' => $category->id, 'audience_id' => $audience->id, 'institution_id' => $institution->id,
   'team_image_token' => (string) Str::uuid(), 'registration_letter_token' => (string) Str::uuid(),
   'explanation_token' => (string) Str::uuid(), 'video_token' => (string) Str::uuid(),
   'explanation_content_pages' => 1, 'explanation_pages_confirmed' => '1',
  ]);

  $submit($middle, $regular)->assertSessionHasErrors('institution_id');
  $submit($high, $regular)->assertSessionHasErrors('registration_letter_token');
  $submit($middle, $extended)->assertSessionHasErrors('registration_letter_token');
  $insert($middle, ['institution' => ['id' => $extended->id]], 1);
  $submit($middle, $extended)->assertSessionHasErrors('institution_id');
  $submit($high, $extended)->assertSessionHasErrors('registration_letter_token');
  $submit($university, $campus)->assertSessionHasErrors('institution_id');
  $submit($university, $regular)->assertSessionHasErrors('institution_id');
  $this->assertSame(18, $projects->count());
 }

 private function restoreTransactionAfterProvisioning(): void
 {
  // MySQL commits the test transaction when provisioning creates project tables.
  $pdo = DB::connection()->getPdo();
  if (!$pdo->inTransaction()) {
   $pdo->beginTransaction();
   \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
  }
 }

 private function uploadToken(string $kind,UploadedFile $file):string{
  $response=$this->postJson(route('submissions.upload'),['upload_id'=>(string)Str::uuid(),'chunk'=>$file,'chunk_index'=>0,'total_chunks'=>1,'file_name'=>$file->getClientOriginalName(),'file_size'=>$file->getSize(),'mime_type'=>$file->getMimeType(),'kind'=>$kind]);
  $response->assertOk()->assertJson(['complete'=>true]);return $response->json('token');
 }
}
