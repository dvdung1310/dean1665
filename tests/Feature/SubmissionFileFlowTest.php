<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\User;
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SubmissionFileFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_rejects_wrong_type_and_accepts_pdf_explanation(): void
    {
        Storage::fake('local');
        $upload=function(string $kind,UploadedFile $file){
            return $this->postJson(route('submissions.upload'),[
                'upload_id'=>(string)Str::uuid(),'chunk'=>$file,'chunk_index'=>0,'total_chunks'=>1,
                'file_name'=>$file->getClientOriginalName(),'file_size'=>$file->getSize(),
                'mime_type'=>$file->getMimeType(),'kind'=>$kind,
            ]);
        };
        $pdf=fn(string $name)=>UploadedFile::fake()->createWithContent($name,"%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF");

        $upload('explanation',$pdf('thuyet-minh.pdf'))->assertOk()->assertJsonPath('complete',true);
        $upload('registration_letter',$pdf('cong-van.pdf'))->assertOk();
        $upload('explanation',UploadedFile::fake()->createWithContent('thuyet-minh.docx','not a PDF'))->assertUnprocessable();
        $upload('evidence',UploadedFile::fake()->createWithContent('anh.jpg','not an image'))->assertUnprocessable();
        $upload('project_image',UploadedFile::fake()->image('anh-du-an.jpg'))->assertUnprocessable();
    }

    public function test_official_submission_requires_explanation_video_and_page_confirmation(): void
    {
        $competition=Competition::create([
            'name'=>'Cuộc thi thử','slug'=>'cuoc-thi-thu','is_active'=>true,
            'submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addDay(),
        ]);
        app(CompetitionTableManager::class)->provision($competition);
        if(!DB::connection()->getPdo()->inTransaction()){
            DB::connection()->getPdo()->beginTransaction();
            \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated=false;
        }
        Storage::fake('local');
        $this->actingAsOfficer();
        $this->post(route('submissions.store',$competition),[
            'status'=>'submitted',
            'leader_name'=>'Học sinh B','leader_school'=>'Trường B','leader_phone'=>'0987654321',
            'leader_email'=>'b@example.com','leader_class'=>'12A','leader_birth_date'=>'2008-05-01','leader_task'=>'Điều phối nhóm','project_title'=>'Dự án',
            'idea'=>'Ý tưởng','description'=>'Mô tả','category_id'=>1,'audience_id'=>1,
            'team_image_token'=>(string)Str::uuid(),
            'project_image_tokens'=>[(string)Str::uuid()],
        ])->assertSessionHasErrors(['explanation_token','video_token','explanation_content_pages','project_image_tokens']);
    }

    public function test_official_submission_saves_each_file_in_its_category(): void
    {
        Storage::fake('local');Storage::fake('public');
        $competition=Competition::create([
            'name'=>'Cuộc thi tệp','slug'=>'cuoc-thi-tep','is_active'=>true,
            'submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addDay(),
            'evidence_max_files'=>2,'evidence_total_mb'=>4,
        ]);
        app(CompetitionTableManager::class)->provision($competition);
        if(!DB::connection()->getPdo()->inTransaction()){
            DB::connection()->getPdo()->beginTransaction();
            \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated=false;
        }
        $category=$competition->categories()->create(['name'=>'Khoa học']);
        $audience=$competition->audiences()->create(['name'=>'Khối THPT']);
        $province=$competition->institutions()->create(['name'=>'Sở GDĐT Tỉnh A','quota_group'=>'school']);
        $upload=function(string $kind,UploadedFile $file){
            return $this->postJson(route('submissions.upload'),[
                'upload_id'=>(string)Str::uuid(),'chunk'=>$file,'chunk_index'=>0,'total_chunks'=>1,
                'file_name'=>$file->getClientOriginalName(),'file_size'=>$file->getSize(),
                'mime_type'=>$file->getMimeType(),'kind'=>$kind,
            ])->assertOk()->json('token');
        };
        $pdf=fn(string $name)=>UploadedFile::fake()->createWithContent($name,"%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF");
        $video=UploadedFile::fake()->createWithContent('video.mp4',hex2bin('000000186674797069736f6d0000000069736f6d6d703431'));
        $this->assertContains($video->getMimeType(),['video/mp4','application/mp4']);
        $this->actingAsOfficer(['audiences'=>['Khối THPT'],'unit'=>'Sở GDĐT Tỉnh A']);
        $mentors=[['name'=>'Nguyễn Minh An','unit'=>'Trường B','role'=>'Hướng dẫn chuyên môn']];
        $fields=[
            'status'=>'submitted','mentors'=>$mentors,
            'leader_name'=>'Học sinh B','leader_school'=>'Trường B','leader_phone'=>'0987654321',
            'leader_email'=>'b@example.com','leader_class'=>'12A','leader_birth_date'=>'2008-05-01','leader_task'=>'Điều phối nhóm','project_title'=>'Dự án',
            'idea'=>'Ý tưởng','description'=>'Mô tả','category_id'=>$category->id,'audience_id'=>$audience->id,
            'institution_id'=>$province->id,'province_id'=>$province->id,
            'team_image_token'=>$upload('team_image',UploadedFile::fake()->image('team.jpg')),
            'explanation_token'=>$upload('explanation',$pdf('description.pdf')),
            'video_token'=>$upload('video',$video),
            'evidence_tokens'=>[$upload('evidence',$video)],
            'explanation_content_pages'=>12,'explanation_pages_confirmed'=>'1',
        ];
        $this->post(route('submissions.store',$competition),array_replace($fields,['leader_birth_date'=>now()->subYears(16)->format('Y-m-d')]))->assertSessionHasErrors('minor_confirmation');
        $this->post(route('submissions.store',$competition),$fields)->assertRedirect(route('portal.projects'))->assertSessionHasNoErrors();
        $project=DB::table($competition->table_prefix.'projects')->first();
        $this->assertSame(12,json_decode($project->data,true)['explanation_content_pages']);
        $this->assertSame([],json_decode($project->data,true)['project_images']);
        $documents=DB::table($competition->table_prefix.'documents')->get()->map(fn($file)=>\App\Support\SubmissionFiles::type($file))->sort()->values()->all();
        $this->assertSame(['evidence','explanation','registration_letter','video'],$documents);
        $this->get(route('submissions.create',$competition))->assertOk()->assertDontSee('data-kind="project_image"',false);
        $this->get(route('portal.edit',[$competition,$project->id]))->assertOk()->assertSee('Video thuyết minh')->assertDontSee('data-kind="project_image"',false);
        $this->put(route('portal.update',[$competition,$project->id]),[
            'status'=>'submitted','mentors'=>$mentors,'title'=>'Dự án cập nhật','category_id'=>$category->id,
            'audience_id'=>$audience->id,'institution_id'=>$province->id,'province_id'=>$province->id,
            'idea'=>'Ý tưởng mới','description'=>'Mô tả mới',
            'explanation_content_pages'=>13,'explanation_pages_confirmed'=>'1',
        ])->assertRedirect(route('portal.show',[$competition,$project->id]))->assertSessionHasNoErrors();
        $this->assertSame(4,DB::table($competition->table_prefix.'documents')->count());
        // Video minh chứng nằm ở mục minh chứng và phát được, không thay video thuyết minh.
        $this->assertDatabaseHas($competition->table_prefix.'documents',['name'=>'Minh chứng bổ sung - video.mp4']);
        $page=$this->get(route('portal.show',[$competition,$project->id]))->assertOk()->assertSeeInOrder(['Video thuyết minh - video.mp4','Minh chứng bổ sung - video.mp4']);
        $this->assertSame(2,substr_count($page->getContent(),'<video controls'));
        $admin=User::factory()->create(['is_admin'=>true]);
        $this->actingAs($admin)->get(route('admin.competitions.projects.edit',[$competition,$project->id]))->assertOk()->assertSee('Minh chứng bổ sung')->assertDontSee('name="project_images[]"',false);
        $existingIds=DB::table($competition->table_prefix.'documents')->pluck('id')->all();
        $this->put(route('admin.competitions.projects.update',[$competition,$project->id]),[
            'mentors'=>$mentors,'title'=>'Dự án admin sửa','category_id'=>$category->id,'audience_id'=>$audience->id,
            'institution_id'=>$province->id,'province_id'=>$province->id,'current_round_id'=>$project->current_round_id,
            'status'=>'submitted','officer_name'=>'Cán bộ A','leader_name'=>'Học sinh B',
            'idea'=>'Ý tưởng','description'=>'Mô tả','explanation_content_pages'=>14,
            'explanation_pages_confirmed'=>'1','keep_document_ids'=>$existingIds,
            'explanation'=>$pdf('thuyet-minh-moi.pdf'),
            'video'=>UploadedFile::fake()->createWithContent('video-moi.mp4',hex2bin('000000186674797069736f6d0000000069736f6d6d703431')),
            'evidence'=>[UploadedFile::fake()->createWithContent('minh-chung.mp4',hex2bin('000000186674797069736f6d0000000069736f6d6d703431'))],
        ])->assertRedirect(route('admin.competitions.projects.show',[$competition,$project->id]))->assertSessionHasNoErrors();
        $savedFiles=DB::table($competition->table_prefix.'documents')->get();
        $this->assertSame(3,substr_count($this->get(route('admin.competitions.projects.show',[$competition,$project->id]))->assertOk()->getContent(),'data-preview-type="video"'));
        $this->assertSame(1,$savedFiles->filter(fn($file)=>\App\Support\SubmissionFiles::type($file)==='explanation')->count());
        $this->assertSame(1,$savedFiles->filter(fn($file)=>\App\Support\SubmissionFiles::type($file)==='video')->count());
        $this->assertSame(2,$savedFiles->filter(fn($file)=>\App\Support\SubmissionFiles::type($file)==='evidence')->count());
        $this->put(route('admin.competitions.projects.update',[$competition,$project->id]),[
            'mentors'=>$mentors,'title'=>'Dự án admin sửa','category_id'=>$category->id,'audience_id'=>$audience->id,
            'institution_id'=>$province->id,'province_id'=>$province->id,'current_round_id'=>$project->current_round_id,
            'status'=>'submitted','officer_name'=>'Cán bộ A','leader_name'=>'Học sinh B',
            'idea'=>'Ý tưởng','description'=>'Mô tả','keep_document_ids'=>$savedFiles->pluck('id')->all(),
            'evidence'=>[UploadedFile::fake()->image('qua-gioi-han.png')],
        ])->assertSessionHasErrors('evidence');
    }
}
