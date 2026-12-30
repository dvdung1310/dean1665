<?php
namespace App\Http\Controllers;
use App\Models\{Competition,Submitter,TemporaryUpload};
use App\Services\CompetitionProjectQuota;
use App\Services\CompetitionTableManager;
use App\Services\OfficerAccount;
use App\Support\OfficerAudiences;
use App\Support\ProjectMentors;
use App\Support\ProjectMembers;
use App\Support\SubmissionFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubmissionController extends Controller
{
 public function index(){return view('submissions.index',['competitions'=>Competition::with('image')->where('is_active',true)->where('submission_starts_at','<=',now())->where('submission_ends_at','>=',now())->latest()->get()]);}
 public function create(Competition $competition,OfficerAccount $officer){abort_unless($competition->is_active&&now()->between($competition->submission_starts_at,$competition->submission_ends_at),404);
  $account=auth('submitter')->user();
  // Nộp bài cần tài khoản: chưa đăng nhập thì đăng nhập; chưa có công văn thì nộp công văn, xong quay lại trang này.
  if(!$account){session()->put('url.intended',route('submissions.create',$competition));return view('submissions.gate',['competition'=>$competition]);}
  if(!$officer->hasLetter($account)){session()->put('url.intended',route('submissions.create',$competition));return redirect()->route('portal.letter');}
  $competition->load(['categories','audiences','institutions']);
  return view('submissions.create',['competition'=>$competition,'account'=>$account]+$this->officerContext($competition,$account));}
 /** What the account brings to a project in this competition: its audiences and unit. */
 private function officerContext(Competition $competition,Submitter $account):array
 {
  $institution=$competition->institutions->find(OfficerAudiences::institutionId($competition,$account));
  return [
   'audiences'=>$competition->audiences->whereIn('id',OfficerAudiences::idsByName($competition,$account->audiences))->values(),
   'institution'=>$institution,
  ];
 }
 public function store(Request $r,Competition $competition,CompetitionTableManager $tm,CompetitionProjectQuota $quota,OfficerAccount $officer){abort_unless($competition->is_active&&now()->between($competition->submission_starts_at,$competition->submission_ends_at),403);
  $account=auth('submitter')->user();
  if(!$account)return redirect()->route('submissions.create',$competition);
  if(!$officer->hasLetter($account)){session()->put('url.intended',route('submissions.create',$competition));return redirect()->route('portal.letter')->withErrors(['registration_letter'=>'Vui lòng nộp công văn cử dự thi trước khi nộp bài.']);}
  $status=$r->validate(['status'=>['required',\Illuminate\Validation\Rule::in(['draft','submitted'])]])['status'];
  $draft=$status==='draft';
  $rules=[
   'project_image_tokens'=>'prohibited',
   'leader_name'=>'required|max:150','leader_school'=>'required|max:200','leader_class'=>'required|max:200','leader_birth_date'=>'required|date|before:today|after:1900-01-01',
   'team_image_token'=>'required|uuid','project_title'=>'required|max:250','category_id'=>'required|integer','audience_id'=>'nullable|integer','idea'=>'required|max:10000','description'=>'required|max:30000','ai_usage'=>'nullable|string|max:5000','competition_history'=>'nullable|string|max:5000','new_development'=>'nullable|string|max:10000','explanation_token'=>'required|uuid','video_token'=>'required|uuid','explanation_content_pages'=>'required|integer|min:1|max:1000','evidence_tokens'=>'nullable|array|max:'.SubmissionFiles::evidenceMax($competition),'evidence_tokens.*'=>'uuid|distinct','minor_confirmation'=>'nullable|boolean',
  ] + ProjectMentors::rules(!$draft) + ProjectMembers::rules(!$draft);
  $r->merge(['members'=>ProjectMembers::withoutBlankRows($r->input('members'))]);
  if($draft){
   foreach(['leader_name','leader_school','leader_class','leader_birth_date','team_image_token','category_id','idea','description','explanation_token','video_token','explanation_content_pages'] as $field){
    if(is_array($rules[$field]))$rules[$field][0]='nullable';
    else $rules[$field]=preg_replace('/^required/', 'nullable', $rules[$field]);
   }
   foreach(['mentors.*.name','mentors.*.unit','mentors.*.role'] as $field)$rules[$field]=array_map(fn($rule)=>str_starts_with($rule,'required_with:')?'nullable':$rule,$rules[$field]);
  }
  $d=$r->validate($rules, ProjectMentors::messages() + ProjectMembers::messages());
  if(isset($d['category_id'])&&!$competition->categories->contains('id',(int)$d['category_id']))abort(422);
  if(!$draft&&empty($d['minor_confirmation'])&&\App\Support\MinorConfirmation::needed([$d['leader_birth_date']??null,...array_column($d['members']??[],'birth_date')]))throw ValidationException::withMessages(['minor_confirmation'=>\App\Support\MinorConfirmation::MESSAGE]);
  // Đối tượng, đơn vị và công văn lấy theo tài khoản cán bộ (Thông tin cán bộ).
  $context=$this->officerContext($competition,$account);
  $ids=$context['audiences']->pluck('id');
  $requested=isset($d['audience_id'])?(int)$d['audience_id']:null;
  $d['audience_id']=$ids->count()===1?$ids->first():($ids->contains($requested)?$requested:null);
  if(!$draft){
   if($ids->isEmpty())throw ValidationException::withMessages(['audience_id'=>'Vui lòng cập nhật đối tượng dự thi trong Thông tin cán bộ.']);
   if(!$d['audience_id'])throw ValidationException::withMessages(['audience_id'=>'Vui lòng chọn đối tượng dự thi của dự án.']);
  }
  $institution=$context['institution'];
  $d['institution_id']=$institution?->id;
  $d['province_id']=$institution?($institution->isProvince()?$institution->id:$institution->parent_id):null;
  $d['officer_audiences']=$context['audiences']->pluck('name')->all();
  $storedPaths = [];
  try {
   DB::transaction(function () use ($r, $competition, $tm, $quota, $d, $status, $account, $draft, &$storedPaths) {
    $institution=!$draft ? $quota->reserve($competition,$d['audience_id'],$d['institution_id']) : (isset($d['audience_id'],$d['institution_id']) ? $quota->institution($competition,$competition->audiences->find($d['audience_id']),$d['institution_id']) : null);
    $this->saveSubmission($r, $competition, $tm, $d, $institution, $storedPaths, $status, $account);
   });
  } catch (\Throwable $exception) {
   if ($storedPaths) Storage::disk('public')->delete($storedPaths);
   throw $exception;
  }
  return redirect()->route('portal.projects')->with('success',$draft?'Đã lưu bản nháp. Bạn có thể hoàn thiện và nộp chính thức sau.':'Nộp dự án thành công.');
 }

 private function saveSubmission(Request $r, Competition $competition, CompetitionTableManager $tm, array $d, ?\App\Models\CompetitionInstitution $institution, array &$storedPaths, string $status, Submitter $submitter): void
 {
  $province=$institution?->isProvince()?$institution:$competition->provinces()->find($d['province_id']??$institution?->parent_id);
  $projects=$tm->table($competition,'projects');$members=$tm->table($competition,'members');$documents=$tm->table($competition,'documents');
  $teamPath=isset($d['team_image_token'])?$this->consumeUpload($r,$d['team_image_token'],'team_image',"competitions/{$competition->id}/teams",$storedPaths)['path']:null;
  $baseRoundId=DB::table($tm->table($competition,'rounds'))->where('name','Vòng cơ sở')->value('id');
  $officerUnit=$institution?->name??$submitter->unit;
  $projectId=DB::table($projects)->insertGetId(['code'=>'DA-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),'title'=>$d['project_title'],'category_id'=>$d['category_id']??null,'audience_id'=>$d['audience_id']??null,'current_round_id'=>$baseRoundId,'summary'=>Str::limit($d['idea']??'',1000,''),'status'=>$status,'submitted_by'=>$submitter->id,'submitted_at'=>$status==='submitted'?now():null,'data'=>json_encode(['institution'=>$institution?->only(['id','name']),'province'=>$province?->only(['id','name']),'officer'=>['name'=>$submitter->name,'position'=>$submitter->position,'unit'=>$officerUnit,'audiences'=>$d['officer_audiences'],'phone'=>$submitter->phone,'email'=>$submitter->email],'leader'=>['name'=>$d['leader_name']??null,'school'=>$d['leader_school']??null,'class'=>$d['leader_class']??null,'birth_date'=>$d['leader_birth_date']??null],'idea'=>$d['idea']??null,'description'=>$d['description']??null,'explanation_content_pages'=>$d['explanation_content_pages']??null,'minor_confirmation'=>!empty($d['minor_confirmation']),'additional_info'=>['ai_usage'=>$d['ai_usage']??null,'competition_history'=>$d['competition_history']??null,'new_development'=>$d['new_development']??null],'mentors'=>ProjectMentors::filledRows($d['mentors']??[]),'team_image'=>$teamPath,'project_images'=>[]],JSON_UNESCAPED_UNICODE),'created_at'=>now(),'updated_at'=>now()]);
  if(filled($d['leader_name']??null))DB::table($members)->insert(['project_id'=>$projectId,'name'=>$d['leader_name'],'email'=>null,'phone'=>null,'role'=>'leader','data'=>json_encode(ProjectMembers::leaderData(['school'=>$d['leader_school']??null,'class'=>$d['leader_class']??null,'birth_date'=>$d['leader_birth_date']??null]),JSON_UNESCAPED_UNICODE),'created_at'=>now(),'updated_at'=>now()]);
  foreach($d['members']??[] as $member)DB::table($members)->insert(['project_id'=>$projectId,'name'=>$member['name'],'email'=>$member['email']??null,'phone'=>$member['phone']??null,'role'=>'member','data'=>json_encode(ProjectMembers::memberData($member),JSON_UNESCAPED_UNICODE),'created_at'=>now(),'updated_at'=>now()]);
  $projectDir="competitions/{$competition->id}/projects/{$projectId}";
  $letter=$this->hasSavedLetter($submitter)?$this->copySavedLetter($submitter,$projectDir,$storedPaths):null;
  if($letter){
  DB::table($documents)->insert([
   'project_id'=>$projectId, 'name'=>Str::limit('Công văn đăng ký dự thi - '.$letter['name'], 255, ''),
   'path'=>$letter['path'], 'disk'=>'public', 'mime_type'=>$letter['mime'],
   'size'=>$letter['size'], 'created_at'=>now(), 'updated_at'=>now(),
  ]);}
  $evidenceSize=0;
  foreach(['explanation','video','evidence'] as $kind){
   $tokens=$kind==='evidence'?($d['evidence_tokens']??[]):array_filter([$d[$kind.'_token']??null]);
   foreach($tokens as $token){
    $file=$this->consumeUpload($r,$token,$kind,"competitions/{$competition->id}/projects/{$projectId}",$storedPaths);
    if($kind==='evidence')$evidenceSize+=$file['size'];
    if($evidenceSize>SubmissionFiles::evidenceBytes($competition))throw ValidationException::withMessages(['evidence_tokens'=>'Tổng dung lượng minh chứng vượt quá giới hạn của cuộc thi.']);
    DB::table($documents)->insert(['project_id'=>$projectId,'name'=>Str::limit(SubmissionFiles::prefix($kind).$file['name'],255,''),'path'=>$file['path'],'disk'=>'public','mime_type'=>$file['mime'],'size'=>$file['size'],'created_at'=>now(),'updated_at'=>now()]);
   }
  }
 }
 private function hasSavedLetter(Submitter $account):bool
 {
  return filled($account->registration_letter_path)&&Storage::disk('local')->exists($account->registration_letter_path);
 }
 private function copySavedLetter(Submitter $submitter,string $directory,array &$storedPaths):array
 {
  $extension=Str::lower(pathinfo($submitter->registration_letter_name,PATHINFO_EXTENSION))?:'pdf';
  $path=$directory.'/'.Str::uuid().'.'.$extension;
  $stream=Storage::disk('local')->readStream($submitter->registration_letter_path);
  abort_unless(is_resource($stream),500);
  $storedPaths[]=$path;
  try{abort_unless(Storage::disk('public')->writeStream($path,$stream),500);}finally{fclose($stream);}
  return ['path'=>$path,'name'=>$submitter->registration_letter_name,'mime'=>$submitter->registration_letter_mime,'size'=>$submitter->registration_letter_size];
 }
 private function consumeUpload(Request $request,string $token,string $kind,string $directory,array &$storedPaths):array
 {
  $key = hash('sha256', $request->session()->token());
  $upload = TemporaryUpload::where('token', $token)->where('session_key', $key)
   ->where('kind', $kind)->whereNull('consumed_at')->lockForUpdate()->first();
  if(!$upload)throw ValidationException::withMessages([$kind.'_token'=>'Vui lòng tải lại tệp đã chọn.']);
  if(in_array($kind,['registration_letter','explanation','video','evidence'],true))SubmissionFiles::validateTemporary($upload,$kind);
  abort_if($upload->size > 524288000, 422, 'File không được vượt quá 500MB.');
  $extension = pathinfo($upload->original_name, PATHINFO_EXTENSION);
  $path = $directory.'/'.Str::uuid().($extension ? '.'.Str::lower($extension) : '');
  $stream = Storage::disk('local')->readStream($upload->path);
  abort_unless(is_resource($stream), 500);
  $storedPaths[] = $path;
  try {
   abort_unless(Storage::disk('public')->writeStream($path, $stream), 500);
  } finally {
   fclose($stream);
  }
  $upload->update(['consumed_at' => now()]);
  DB::afterCommit(fn () => Storage::disk('local')->delete($upload->path));

  return ['path'=>$path,'name'=>$upload->original_name,'mime'=>$upload->mime_type,'size'=>$upload->size];
 }
}
