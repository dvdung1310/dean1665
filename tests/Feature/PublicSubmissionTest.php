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
  $this->get(route('submissions.index'))->assertOk()->assertSee('Hỗ trợ cuộc thi');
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
 public function test_officer_must_log_in_and_send_letter_before_submitting():void{
  Storage::fake('local');
  $c=Competition::create(['name'=>'Cuộc thi mở','slug'=>'cuoc-thi-mo','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addDay(),'is_active'=>true]);app(CompetitionTableManager::class)->provision($c);$this->restoreTransactionAfterProvisioning();
  $create=route('submissions.create',$c);
  // Tắt tự đăng ký: chỉ có đăng nhập, link đăng ký chuyển về trang đăng nhập.
  \App\Models\Setting::put('officer',\App\Support\OfficerPortal::REGISTER_KEY,false);
  $this->get($create)->assertOk()->assertSee(route('portal.login'))->assertDontSee('dang-ky')->assertDontSee('name="project_title"',false);
  $this->get('/tai-khoan-du-thi/dang-ky')->assertRedirect('/tai-khoan-du-thi/dang-nhap');
  $this->post('/tai-khoan-du-thi/dang-ky',['email'=>'x@example.com'])->assertRedirect('/tai-khoan-du-thi/dang-nhap');
  $this->get(route('account'))->assertRedirect(route('portal.login'));
  $this->get(route('portal.letter'))->assertRedirect(route('portal.login'));
  $this->get(route('portal.login'))->assertOk()->assertDontSee('dang-ky');
  $this->get($create)->assertOk();
  $this->post(route('submissions.store',$c),['status'=>'submitted'])->assertRedirect($create);
  $account=Submitter::create(['name'=>'Cán bộ A','email'=>'a@example.com','phone'=>'0912345678','password'=>'secret123']);
  $this->post(route('portal.login'),['email'=>'a@example.com','password'=>'sai-mat-khau'])->assertSessionHasErrors('email');
  // Chưa có công văn: chỉ nộp được công văn, kể cả nháp cũng chưa lưu được.
  $this->post(route('portal.login'),['email'=>'a@example.com','password'=>'secret123'])->assertRedirect(route('portal.letter'));
  $this->get(route('portal.projects'))->assertOk()->assertSee(route('portal.letter'));
  $this->get($create)->assertRedirect(route('portal.letter'));
  $this->post(route('submissions.store',$c),['status'=>'draft','project_title'=>'Nháp'])->assertRedirect(route('portal.letter'));
  $this->assertDatabaseCount($c->table_prefix.'projects',0);
  $this->get(route('portal.letter'))->assertOk()->assertSee('name="registration_letter"',false);
  $this->put(route('portal.letter.store'))->assertSessionHasErrors('registration_letter');
  $this->put(route('portal.letter.store'),['registration_letter'=>UploadedFile::fake()->create('cv.docx',5)])->assertSessionHasErrors('registration_letter');
  $this->assertNull($account->fresh()->registration_letter_path);
  // Nộp xong quay lại đúng cuộc thi đang chọn và nộp bài được.
  $this->put(route('portal.letter.store'),['registration_letter'=>UploadedFile::fake()->createWithContent('cv.pdf',"%PDF-1.4\n%%EOF")])->assertRedirect($create)->assertSessionHasNoErrors();
  Storage::disk('local')->assertExists($account->fresh()->registration_letter_path);
  $this->get($create)->assertOk()->assertSee('name="project_title"',false)->assertSee('Sửa thông tin cán bộ')->assertSee('cv.pdf');
  $this->get(route('portal.letter'))->assertRedirect(route('portal.profile'));
  $this->post(route('portal.logout'))->assertRedirect(route('portal.login'));
  $this->post(route('portal.login'),['email'=>'a@example.com','password'=>'secret123'])->assertRedirect(route('portal.projects'));
 }
 public function test_officer_registration_and_login_can_be_toggled_by_admin():void{
  $c=Competition::create(['name'=>'Cuộc thi mở','slug'=>'cuoc-thi-mo','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addDay(),'is_active'=>true]);
  $create=route('submissions.create',$c);$register=route('portal.register',['cuoc-thi'=>$c->slug]);
  $admin=\App\Models\User::factory()->create(['is_admin'=>true]);
  $toggle=function(string $registerOn,string $loginOn)use($admin){
   $this->actingAs($admin)->put(route('admin.settings.update'),['site_name'=>'Dean1665','menu_items'=>[['id'=>'home','label'=>'Trang chủ','url'=>'/','parent_id'=>'','enabled'=>'1']],'officer'=>['register_enabled'=>$registerOn,'login_enabled'=>$loginOn]])->assertSessionHasNoErrors();
   auth('web')->logout();
  };
  // Mặc định mở cả hai.
  $this->get($create)->assertOk()->assertSee(route('portal.login'))->assertSee($register);
  $this->get(route('portal.login'))->assertOk()->assertSee(route('portal.register'))->assertSee(route('portal.password.request'));
  $this->get(route('portal.password.request'))->assertOk();
  $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk()->assertSee('name="officer[register_enabled]"',false)->assertSee('name="officer[login_enabled]"',false);
  // Tắt đăng nhập: quên mật khẩu cũng đóng.
  $toggle('1','0');
  $this->get($create)->assertOk()->assertSee($register)->assertDontSee(route('portal.login'));
  foreach(['portal.login','portal.password.request','portal.password.reset','account'] as $name)$this->get(route($name))->assertRedirect(route('portal.register'));
  foreach(['portal.login','portal.password.request','portal.password.reset'] as $name)$this->post(route($name),['email'=>'a@example.com'])->assertRedirect(route('portal.register'));
  // Tắt đăng ký.
  $toggle('0','1');
  $this->get($create)->assertOk()->assertSee(route('portal.login'))->assertDontSee($register);
  $this->get(route('portal.register'))->assertRedirect(route('portal.login'));
  $this->post(route('portal.register'),['email'=>'a@example.com'])->assertRedirect(route('portal.login'));
  // Tắt cả hai.
  $toggle('0','0');
  $this->get($create)->assertOk()->assertSee('tạm thời chưa mở đăng ký và đăng nhập');
  $this->get(route('portal.login'))->assertRedirect(url('/'));
  $this->assertSame(0,Submitter::count());
 }
 public function test_officer_registers_with_letter_and_returns_to_the_submission_form():void{
  $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
  Storage::fake('local');
  $c=Competition::create(['name'=>'Cuộc thi mở','slug'=>'cuoc-thi-mo','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addDay(),'is_active'=>true]);app(CompetitionTableManager::class)->provision($c);$this->restoreTransactionAfterProvisioning();
  $thpt=$c->audiences()->create(['name'=>'Học sinh THPT']);$uni=$c->audiences()->create(['name'=>'Sinh viên GDĐH']);$province=$c->institutions()->create(['name'=>'Sở GDĐT Tỉnh A','quota_group'=>'school']);
  Submitter::create(['name'=>'Đã có','email'=>'taken@example.com','phone'=>'0900000000','password'=>'secret123']);
  $this->get(route('submissions.create',$c))->assertOk();
  $this->get(route('portal.register',['cuoc-thi'=>$c->slug]))->assertOk()->assertSee('name="officer_audience_ids[]"',false)->assertSee('name="registration_letter"',false)->assertSee(route('portal.login'));
  $register=fn(array $over=[])=>$this->post(route('portal.register'),array_replace(['name'=>'Lê Văn C','position'=>'Giáo viên','phone'=>'0911111111','email'=>'C@example.com','password'=>'secret123','password_confirmation'=>'secret123','competition'=>$c->slug,'officer_audience_ids'=>[$thpt->id],'institution_id'=>$province->id,'registration_letter'=>UploadedFile::fake()->createWithContent('cv-can-bo.pdf',"%PDF-1.4\n%%EOF")],$over));
  $register(['email'=>'taken@example.com'])->assertSessionHasErrors('email');
  $register(['officer_audience_ids'=>[$thpt->id,$uni->id]])->assertSessionHasErrors('officer_audience_ids');
  $register(['password_confirmation'=>'khac123'])->assertSessionHasErrors('password');
  $register(['registration_letter'=>null])->assertSessionHasErrors('registration_letter');
  $this->assertSame(1,Submitter::count());
  $register()->assertRedirect(route('submissions.create',$c))->assertSessionHasNoErrors();
  $this->assertAuthenticated('submitter');
  $account=Submitter::where('email','c@example.com')->sole();
  $this->assertSame([['Học sinh THPT'],'Sở GDĐT Tỉnh A','cv-can-bo.pdf'],[$account->audiences,$account->unit,$account->registration_letter_name]);
  // Đã có công văn từ lúc đăng ký nên vào thẳng form nộp bài.
  $this->get(route('submissions.create',$c))->assertOk()->assertSee('name="project_title"',false)->assertSee('cv-can-bo.pdf');
 }
 public function test_officer_resets_a_forgotten_password_with_an_emailed_code():void{
  $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
  \Illuminate\Support\Facades\Mail::fake();
  $sent=fn()=>\Illuminate\Support\Facades\Mail::sent(\App\Mail\PasswordResetCode::class);
  $account=Submitter::create(['name'=>'Cán bộ A','email'=>'a@example.com','phone'=>'0912345678','password'=>'secret123']);
  $request=route('portal.password.request');$reset=route('portal.password.reset');
  $new=['password'=>'matkhaumoi','password_confirmation'=>'matkhaumoi'];
  $this->get($reset)->assertRedirect($request);
  // Email lạ: phản hồi giống hệt, không gửi thư.
  $this->post($request,['email'=>'la@example.com'])->assertRedirect($reset);
  $this->assertCount(0,$sent());
  $this->post($request,['email'=>'a@example.com'])->assertRedirect($reset);
  $mail=$sent()->sole();$this->assertTrue($mail->hasTo('a@example.com'));
  $this->get($reset)->assertOk()->assertSee('name="code"',false);
  $wrong=$mail->code==='111111'?'222222':'111111';
  $this->post($reset,$new+['code'=>$wrong])->assertSessionHasErrors('code');
  $this->post($reset,['password'=>'abc','password_confirmation'=>'abc','code'=>$mail->code])->assertSessionHasErrors('password');
  $this->post($reset,$new+['code'=>$mail->code])->assertRedirect(route('portal.login'))->assertSessionHasNoErrors();
  $this->get(route('portal.login'))->assertSee('Đã đổi mật khẩu');
  // Mã chỉ dùng một lần; mật khẩu cũ hết hiệu lực.
  $this->post($reset,$new+['code'=>$mail->code])->assertRedirect($request);
  $this->post(route('portal.login'),['email'=>'a@example.com','password'=>'secret123'])->assertSessionHasErrors('email');
  $this->post(route('portal.login'),['email'=>'a@example.com','password'=>'matkhaumoi'])->assertRedirect(route('portal.letter'));
  auth('submitter')->logout();
  // Quá 5 lần sai hoặc quá 5 phút thì phải xin mã mới.
  $this->post($request,['email'=>'a@example.com']);$code=$sent()->last()->code;$wrong=$code==='111111'?'222222':'111111';
  foreach(range(1,5) as $i)$this->post($reset,$new+['code'=>$wrong])->assertSessionHasErrors('code');
  $this->post($reset,$new+['code'=>$code])->assertRedirect($request);
  $this->post($request,['email'=>'a@example.com']);$code=$sent()->last()->code;
  $this->travel(6)->minutes();
  $this->post($reset,$new+['code'=>$code])->assertRedirect($request);
  $this->assertTrue(\Illuminate\Support\Facades\Hash::check('matkhaumoi',$account->fresh()->password));
 }
 public function test_representative_can_submit_and_login_to_view_project():void{
  Storage::fake('public');Storage::fake('local');$c=Competition::create(['name'=>'Cuộc thi 2027','slug'=>'cuoc-thi-2027','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addDay(),'is_active'=>true]);app(CompetitionTableManager::class)->provision($c);$this->restoreTransactionAfterProvisioning();$cat=$c->categories()->create(['name'=>'Công nghệ']);$aud=$c->audiences()->create(['name'=>'Sinh viên']);$province=$c->institutions()->create(['name'=>'Sở Tỉnh A','quota_group'=>'school']);
  $officer=$this->actingAsOfficer(['name'=>'Nguyễn Văn A','position'=>'Giảng viên','email'=>'a@example.com','phone'=>'0912345678','audiences'=>['Sinh viên']],false);
  $pdf=fn($name)=>UploadedFile::fake()->createWithContent($name,"%PDF-1.4\n%%EOF");
  $team=$this->uploadToken('team_image',UploadedFile::fake()->image('team.jpg'));$document=$this->uploadToken('evidence',$pdf('hoso.pdf'));
  $explanation=$this->uploadToken('explanation',$pdf('thuyet-minh.pdf'));
  $video=$this->uploadToken('video',UploadedFile::fake()->createWithContent('video.mp4',hex2bin('000000186674797069736f6d0000000069736f6d6d703431')));
  $submission = ['status'=>'submitted','officer_name'=>'Nguyễn Văn A','officer_position'=>'Giảng viên','officer_unit'=>'Trường A','officer_phone'=>'0912345678','officer_email'=>'a@example.com','leader_name'=>'Trần B','leader_school'=>'Trường A','leader_phone'=>'0987654321','leader_email'=>'b@example.com','leader_class'=>'12A','leader_birth_date'=>'2008-05-01','team_image_token'=>$team,'project_title'=>'Dự án xanh','category_id'=>$cat->id,'audience_id'=>$aud->id,'province_id'=>$province->id,'idea'=>'Một ý tưởng sáng tạo','description'=>'Mô tả đầy đủ dự án','evidence_tokens'=>[$document],'explanation_token'=>$explanation,'video_token'=>$video,'explanation_content_pages'=>12,'explanation_pages_confirmed'=>'1'];
  $url = route('submissions.store', $c);
  $mentor = ['name' => 'Nguyễn Minh An', 'unit' => 'Trường A', 'role' => 'Hướng dẫn chuyên môn'];
  $this->post($url, $submission + ['mentors' => [$mentor]])->assertRedirect(route('portal.letter'))->assertSessionHasErrors('registration_letter');
  $this->assertDatabaseCount($c->table_prefix.'projects', 0);
  Storage::disk('local')->put('submitters/letter.pdf', "%PDF-1.4\n%%EOF");
  $officer->update(['registration_letter_path'=>'submitters/letter.pdf','registration_letter_name'=>'cong-van-ban-dau.pdf','registration_letter_mime'=>'application/pdf','registration_letter_size'=>15]);
  // Nộp chính thức phải có ít nhất một người hướng dẫn.
  $this->post($url, $submission)->assertSessionHasErrors(['mentors', 'mentors.0.name', 'mentors.0.unit', 'mentors.0.role']);
  $response = $this->post($url, $submission + [
   'mentors' => [$mentor, ['name' => '', 'unit' => '', 'role' => '']],
  ]);
  $response->assertRedirect(route('portal.projects'));$this->assertSame('Nguyễn Văn A',json_decode(DB::table($c->table_prefix.'projects')->value('data'),true)['officer']['name']);$this->assertEquals('Dự án xanh',DB::table($c->table_prefix.'projects')->value('title'));$this->assertEquals(4,DB::table($c->table_prefix.'documents')->count());$this->get(route('portal.projects'))->assertOk()->assertSee('Dự án xanh');$this->get(route('submissions.create',$c))->assertOk()->assertSee('0912345678')->assertSee('cong-van-ban-dau.pdf')->assertDontSee('name="officer_name"',false);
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
  $this->put($saveUrl, $changes + ['mentors' => [$mentor]])->assertRedirect($showUrl)->assertSessionHasNoErrors();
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
  $minorMember = ['name' => 'Em nhỏ', 'birth_date' => now()->subYears(15)->format('Y-m-d'), 'class' => 'Lớp 9', 'team_role' => 'Thiết kế'];
  $this->put($saveUrl, $changes + ['mentors' => [$mentor], 'edit_members' => '1', 'members' => [$minorMember]])->assertSessionHasErrors('minor_confirmation');
  $this->put($saveUrl, $changes + [
   'officer' => array_replace($original['officer'], ['position' => 'Điều phối viên']),
   'leader' => array_replace($original['leader'], ['name' => 'Trần Bình']),
   'edit_members' => '1', 'members' => [['name' => 'Nguyễn C', 'birth_date' => '2008-09-02', 'class' => 'Lớp 12A', 'team_role' => 'Lập trình']],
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
   ->assertOk()->assertSee('cong-van-moi.pdf')->assertDontSee('Thay công văn')->assertDontSee('name="officer_name"', false);
  $adminShow = route('admin.competitions.projects.show', [$c, $project->id]);
  $this->actingAs($admin, 'web');
   $adminUpdate = route('admin.competitions.projects.update', [$c, $project->id]);
   $adminFields = [
    'title' => $changes['title'], 'category_id' => $cat->id, 'audience_id' => $aud->id,
    'current_round_id' => $project->current_round_id, 'status' => 'submitted',
    'officer_name' => 'Nguyễn Văn A', 'leader_name' => 'Trần Bình', 'mentors' => [$mentor, $secondMentor],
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
  Storage::fake('local');
  $officer = $this->actingAsOfficer();
  // The audience and unit come from the officer's account; a passing quota check fails next on the fake upload token.
  $submit = fn ($audience, $institution) => $officer->update(['audiences' => [$audience->name], 'unit' => $institution->name, 'unit_province' => null]) ? $this->post($url, [
   'status' => 'submitted',
   'leader_name' => 'Trần B', 'leader_school' => 'Trường A', 'leader_phone' => '0987654321',
   'leader_email' => 'leader@example.com', 'leader_class' => '12A', 'leader_birth_date' => '2008-05-01',
   'project_title' => 'Dự án mới', 'idea' => 'Ý tưởng', 'description' => 'Mô tả',
   'category_id' => $category->id, 'audience_id' => $audience->id, 'institution_id' => $institution->id,
   'team_image_token' => (string) Str::uuid(), 'registration_letter_token' => (string) Str::uuid(),
   'explanation_token' => (string) Str::uuid(), 'video_token' => (string) Str::uuid(),
   'explanation_content_pages' => 1,
   'mentors' => [['name' => 'Nguyễn Minh An', 'unit' => 'Trường A', 'role' => 'Hướng dẫn chuyên môn']],
  ]) : null;

  $submit($middle, $regular)->assertSessionHasErrors('institution_id');
  $submit($high, $regular)->assertSessionHasErrors('team_image_token');
  $submit($middle, $extended)->assertSessionHasErrors('team_image_token');
  $insert($middle, ['institution' => ['id' => $extended->id]], 1);
  $submit($middle, $extended)->assertSessionHasErrors('institution_id');
  $submit($high, $extended)->assertSessionHasErrors('team_image_token');
  $submit($university, $campus)->assertSessionHasErrors('institution_id');
  $submit($university, $regular)->assertSessionHasErrors('institution_id');
  $this->assertSame(18, $projects->count());
 }

 public function test_admin_creates_account_then_officer_sends_letter_and_submits():void{
  $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
  Storage::fake('public');Storage::fake('local');
  $c=Competition::create(['name'=>'Cuộc thi 2028','slug'=>'cuoc-thi-2028','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addDay(),'is_active'=>true]);app(CompetitionTableManager::class)->provision($c);$this->restoreTransactionAfterProvisioning();
  $cat=$c->categories()->create(['name'=>'Công nghệ']);$aud=$c->audiences()->create(['name'=>'Học sinh THPT']);$thcs=$c->audiences()->create(['name'=>'Học sinh THCS']);$uni=$c->audiences()->create(['name'=>'Sinh viên GDĐH']);$province=$c->institutions()->create(['name'=>'Sở GDĐT Tỉnh A','quota_group'=>'school']);
  $pdf=fn($name)=>UploadedFile::fake()->createWithContent($name,"%PDF-1.4\n%%EOF");
  Submitter::create(['name'=>'Đã có','email'=>'taken@example.com','phone'=>'0900000000','password'=>'secret123']);
  $admin=\App\Models\User::factory()->create(['is_admin'=>true]);
  $this->actingAs($admin)->get(route('admin.submitters.create'))->assertOk()->assertSee('name="officer_audience_ids[]"',false)->assertDontSee('name="registration_letter"',false);
  $create=fn(array $over=[])=>$this->actingAs($admin)->post(route('admin.submitters.store'),array_replace(['name'=>'Lê Văn C','position'=>'Giáo viên','phone'=>'0911111111','email'=>'c@example.com','password'=>'secret123','password_confirmation'=>'secret123','officer_audience_ids'=>[$aud->id,$thcs->id],'institution_id'=>$province->id],$over));
  $create(['email'=>'taken@example.com'])->assertSessionHasErrors('email');
  $create(['officer_audience_ids'=>[$aud->id,$uni->id]])->assertSessionHasErrors('officer_audience_ids');
  $create(['officer_audience_ids'=>[]])->assertSessionHasErrors('officer_audience_ids');
  $create(['password_confirmation'=>'khac123'])->assertSessionHasErrors('password');
  $create()->assertRedirect(route('admin.submitters.index'))->assertSessionHasNoErrors();
  $this->assertGuest('submitter');
  $this->post(route('portal.login'),['email'=>'c@example.com','password'=>'secret123'])->assertRedirect(route('portal.letter'));
  $this->assertAuthenticated('submitter');
  $this->put(route('portal.letter.store'),['registration_letter'=>$pdf('cv-can-bo.pdf')])->assertSessionHasNoErrors();
  $account=Submitter::where('email','c@example.com')->first();
  $this->assertSame([['Học sinh THPT','Học sinh THCS'],'Sở GDĐT Tỉnh A','cv-can-bo.pdf'],[$account->audiences,$account->unit,$account->registration_letter_name]);
  $this->get(route('submissions.create',$c))->assertOk()->assertSee('cv-can-bo.pdf')->assertSee('Sở GDĐT Tỉnh A')->assertSee('name="audience_id"',false)->assertDontSee('name="officer_audience_ids[]"',false);
  $base=fn()=>['status'=>'submitted','leader_name'=>'Trần B','leader_school'=>'THPT A','leader_class'=>'12A','leader_birth_date'=>'2008-05-01','team_image_token'=>$this->uploadToken('team_image',UploadedFile::fake()->image('team.jpg')),'project_title'=>'Dự án 2','category_id'=>$cat->id,'idea'=>'Ý tưởng','description'=>'Mô tả','explanation_token'=>$this->uploadToken('explanation',$pdf('tm.pdf')),'video_token'=>$this->uploadToken('video',UploadedFile::fake()->createWithContent('v.mp4',hex2bin('000000186674797069736f6d0000000069736f6d6d703431'))),'explanation_content_pages'=>5,'mentors'=>[['name'=>'Nguyễn Minh An','unit'=>'THPT A','role'=>'Hướng dẫn chuyên môn']],'members'=>[['name'=>'Nguyễn C','birth_date'=>'2008-09-02','class'=>'12A','team_role'=>'Lập trình']]];
  $this->post(route('submissions.store',$c),$base())->assertSessionHasErrors('audience_id');
  $this->post(route('submissions.store',$c),$base()+['audience_id'=>$uni->id])->assertSessionHasErrors('audience_id');
  $this->post(route('submissions.store',$c),$base()+['audience_id'=>$thcs->id])->assertRedirect(route('portal.projects'))->assertSessionHasNoErrors();
  $second=DB::table($c->table_prefix.'projects')->where('title','Dự án 2')->first();
  $data=json_decode($second->data,true);
  $this->assertSame([$thcs->id,'Sở GDĐT Tỉnh A','Lê Văn C',$province->id],[(int)$second->audience_id,$data['officer']['unit'],$data['officer']['name'],$data['institution']['id']]);
  $this->assertDatabaseHas($c->table_prefix.'documents',['project_id'=>$second->id,'name'=>'Công văn đăng ký dự thi - cv-can-bo.pdf']);
 }
 public function test_officer_can_edit_profile_info_audiences_unit_and_letter():void{
  Storage::fake('local');
  $c=Competition::create(['name'=>'Cuộc thi 2029','slug'=>'cuoc-thi-2029','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addDay(),'is_active'=>true]);app(CompetitionTableManager::class)->provision($c);$this->restoreTransactionAfterProvisioning();
  $thpt=$c->audiences()->create(['name'=>'Học sinh THPT']);$thcs=$c->audiences()->create(['name'=>'Học sinh THCS']);$uni=$c->audiences()->create(['name'=>'Sinh viên GDĐH']);
  $province=$c->institutions()->create(['name'=>'Sở GDĐT Tỉnh B','quota_group'=>'school']);
  $school=$c->institutions()->create(['name'=>'Trường Đại học B','quota_group'=>'university','parent_id'=>$province->id]);
  $account=Submitter::create(['name'=>'Cán bộ D','position'=>'Giáo viên','email'=>'d@example.com','phone'=>'0922222222','password'=>'0922222222']);
  Submitter::create(['name'=>'Khác','email'=>'other@example.com','phone'=>'0933333333','password'=>'0933333333']);
  $projectId=DB::table($c->table_prefix.'projects')->insertGetId(['code'=>'DA-1','title'=>'Dự án D','status'=>'submitted','submitted_by'=>$account->id,'data'=>json_encode(['officer'=>['name'=>'Cán bộ D','phone'=>'0922222222']]),'created_at'=>now(),'updated_at'=>now()]);
  $this->actingAs($account,'submitter');
  $this->get(route('portal.projects'))->assertOk()->assertSee(route('portal.profile'));
  $this->get(route('portal.profile'))->assertOk()->assertSee('Thông tin cán bộ nộp bài')->assertSee('name="officer_audience_ids[]"',false);
  $base=['name'=>'Cán bộ D mới','position'=>'Hiệu phó','phone'=>'0944444444','email'=>'d@example.com'];
  $this->put(route('portal.profile.update'),array_replace($base,['email'=>'other@example.com']))->assertSessionHasErrors('email');
  $this->put(route('portal.profile.update'),$base+['officer_audience_ids'=>[$thpt->id,$uni->id]])->assertSessionHasErrors('officer_audience_ids');
  $this->put(route('portal.profile.update'),$base+['officer_audience_ids'=>[$uni->id],'institution_id'=>$school->id,'province_id'=>$province->id,
   'registration_letter'=>UploadedFile::fake()->createWithContent('cv-moi.pdf',"%PDF-1.4\n%%EOF")])->assertRedirect(route('portal.profile'))->assertSessionHasNoErrors();
  $account->refresh();
  $this->assertSame(['Cán bộ D mới','Hiệu phó','0944444444',['Sinh viên GDĐH'],'Trường Đại học B','Sở GDĐT Tỉnh B','cv-moi.pdf'],[$account->name,$account->position,$account->phone,$account->audiences,$account->unit,$account->unit_province,$account->registration_letter_name]);
  Storage::disk('local')->assertExists($account->registration_letter_path);
  $this->get(route('portal.profile.letter'))->assertOk()->assertHeader('Content-Type','application/pdf');
  $officer=json_decode(DB::table($c->table_prefix.'projects')->where('id',$projectId)->value('data'),true)['officer'];
  $this->assertSame(['Cán bộ D mới','Hiệu phó','0944444444'],[$officer['name'],$officer['position'],$officer['phone']]);
  $this->put(route('portal.profile.update'),$base+['officer_audience_ids'=>[$thpt->id,$thcs->id],'institution_id'=>$province->id])->assertSessionHasNoErrors();
  $this->assertSame(['Học sinh THPT','Học sinh THCS'],$account->fresh()->audiences);
  $this->assertSame('Sở GDĐT Tỉnh B',$account->fresh()->unit);
  $this->get(route('submissions.create',$c))->assertOk()->assertSee('Sở GDĐT Tỉnh B')->assertSee('Học sinh THCS, Học sinh THPT',false);
 }
 public function test_officer_can_add_a_missing_school_to_the_chosen_province():void{
  $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
  Storage::fake('local');
  $c=Competition::create(['name'=>'Cuộc thi 2030','slug'=>'cuoc-thi-2030','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addDay(),'is_active'=>true]);app(CompetitionTableManager::class)->provision($c);$this->restoreTransactionAfterProvisioning();
  $thpt=$c->audiences()->create(['name'=>'Học sinh THPT']);$uni=$c->audiences()->create(['name'=>'Sinh viên GDĐH']);$voc=$c->audiences()->create(['name'=>'Sinh viên GDNN']);
  $a=$c->institutions()->create(['name'=>'Tỉnh A','quota_group'=>'school']);$b=$c->institutions()->create(['name'=>'Tỉnh B','quota_group'=>'school']);
  $this->actingAs(\App\Models\User::factory()->create(['is_admin'=>true]));
  $create=fn(string $email,array $over=[])=>$this->post(route('admin.submitters.store'),array_replace(['name'=>'Cán bộ','position'=>'Giảng viên','phone'=>'0911111111','email'=>$email,'password'=>'secret123','password_confirmation'=>'secret123','officer_audience_ids'=>[$uni->id],'province_id'=>$a->id,'new_institution_name'=>'  Trường Đại học   Mới '],$over));
  $schools=fn()=>$c->institutions()->whereNotNull('parent_id')->get();
  $this->get(route('admin.submitters.create'))->assertOk()->assertSee('name="new_institution_name"',false);
  $create('a@example.com',['password'=>'','name'=>''])->assertSessionHasErrors(['password'=>'Vui lòng nhập mật khẩu.','name'=>'Vui lòng nhập họ và tên.']);
  // Nothing is added when the account itself is rejected.
  $create('a@example.com',['password_confirmation'=>'khac123'])->assertSessionHasErrors('password');
  $create('a@example.com',['province_id'=>null])->assertSessionHasErrors('province_id');
  $create('a@example.com',['province_id'=>999999])->assertSessionHasErrors('province_id');
  $create('a@example.com',['new_institution_name'=>'?!.'])->assertSessionHasErrors('new_institution_name');
  Submitter::created(fn($account)=>$account->email==='fail@example.com'?throw \Illuminate\Validation\ValidationException::withMessages(['email'=>'Lỗi sau khi đã thêm trường.']):null);
  $create('fail@example.com')->assertSessionHasErrors('email');
  $create('a@example.com',['officer_audience_ids'=>[$thpt->id]])->assertSessionHasErrors('institution_id');
  $this->assertCount(0,$schools());$this->assertSame(0,Submitter::count());
  $create('a@example.com')->assertSessionHasNoErrors();
  $school=$schools()->sole();
  $this->assertSame(['Trường Đại học Mới','university',$a->id],[$school->name,$school->quota_group,(int)$school->parent_id]);
  $account=Submitter::where('email','a@example.com')->first();
  $this->assertSame(['Trường Đại học Mới','Tỉnh A'],[$account->unit,$account->unit_province]);
  // The next officer finds it in the list; typing it again reuses it; another province or group is refused.
  $create('b@example.com',['new_institution_name'=>'trường đại học mới'])->assertSessionHasNoErrors();
  $this->assertSame('Trường Đại học Mới',Submitter::where('email','b@example.com')->value('unit'));
  $create('c@example.com',['province_id'=>$b->id])->assertSessionHasErrors('new_institution_name');
  $create('c@example.com',['officer_audience_ids'=>[$voc->id]])->assertSessionHasErrors('new_institution_name');
  $this->assertCount(1,$schools());
  // Same on the profile page.
  $this->actingAs($account,'submitter')->put(route('portal.profile.update'),['name'=>'Cán bộ','position'=>'Giảng viên','phone'=>'0911111111','email'=>'a@example.com','officer_audience_ids'=>[$voc->id],'province_id'=>$b->id,'new_institution_name'=>'Trường Cao đẳng Mới'])->assertSessionHasNoErrors();
  $this->assertSame(['Trường Cao đẳng Mới','Tỉnh B'],[$account->fresh()->unit,$account->fresh()->unit_province]);
  $this->assertDatabaseHas('competition_institutions',['competition_id'=>$c->id,'name'=>'Trường Cao đẳng Mới','quota_group'=>'vocational','parent_id'=>$b->id]);
  $this->get(route('portal.profile'))->assertOk()->assertSee('Trường Cao đẳng Mới');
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
