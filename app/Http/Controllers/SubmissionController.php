<?php
namespace App\Http\Controllers;
use App\Models\{Competition,Submitter,TemporaryUpload};
use App\Services\CompetitionProjectQuota;
use App\Services\CompetitionTableManager;
use App\Support\ProjectMentors;
use App\Support\SubmissionFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubmissionController extends Controller
{
 public function index(){return view('submissions.index',['competitions'=>Competition::with('image')->where('is_active',true)->where('submission_starts_at','<=',now())->where('submission_ends_at','>=',now())->latest()->get()]);}
 public function create(Competition $competition,CompetitionTableManager $tm){abort_unless($competition->is_active&&now()->between($competition->submission_starts_at,$competition->submission_ends_at),404);$account=auth('submitter')->user();$defaults=$account?['name'=>$account->name,'position'=>$account->position,'unit'=>$account->unit,'phone'=>$account->phone,'email'=>$account->email]:[];if($account&&(!filled($defaults['position'])||!filled($defaults['unit']))){$last=DB::table($tm->table($competition,'projects'))->where('submitted_by',$account->id)->latest('id')->first();$officer=$last?json_decode($last->data,true)['officer']??[]:[];$defaults['position']=$defaults['position']?:($officer['position']??null);$defaults['unit']=$defaults['unit']?:($officer['unit']??null);}return view('submissions.create',['competition'=>$competition->load(['categories','audiences','institutions']),'officerDefaults'=>$defaults]);}
 public function checkOfficer(Request $r)
 {
  $d=$r->validate(['email'=>['required','email:rfc','max:190'],'phone'=>['required','regex:/^0[0-9]{9}$/']]);
  $email=strtolower(trim($d['email']));$existing=Submitter::where('email',$email)->first();
  if($existing&&$existing->phone!==$d['phone'])return response()->json(['valid'=>false,'field'=>'officer_phone','message'=>'Email này đã tồn tại nhưng số điện thoại không khớp. Vui lòng kiểm tra lại số điện thoại.'],422);
  return response()->json(['valid'=>true,'existing'=>(bool)$existing]);
 }
 public function store(Request $r,Competition $competition,CompetitionTableManager $tm,CompetitionProjectQuota $quota){abort_unless($competition->is_active&&now()->between($competition->submission_starts_at,$competition->submission_ends_at),403);
  $status=$r->validate(['status'=>['required',\Illuminate\Validation\Rule::in(['draft','submitted'])]])['status'];
  $draft=$status==='draft';
  $rules=[
   'project_image_tokens'=>'prohibited',
   'officer_name'=>'required|max:150','officer_position'=>'required|max:150','officer_unit'=>'required|max:200','officer_phone'=>['required','regex:/^0[0-9]{9}$/'],'officer_email'=>['required','email:rfc','max:190'],
   'leader_name'=>'required|max:150','leader_school'=>'required|max:200','leader_phone'=>['required','regex:/^0[0-9]{9}$/'],'leader_email'=>'required|email:rfc|max:190','leader_class'=>'required|max:100',
   'member_name'=>'nullable|array|max:20','member_name.*'=>'nullable|max:150','member_phone.*'=>'nullable|max:30','member_email.*'=>'nullable|email|max:190','member_class.*'=>'nullable|max:100',
   'registration_letter_token'=>'required|uuid',
   'institution_id'=>'nullable|integer','province_id'=>'nullable|integer',
   'team_image_token'=>'required|uuid','project_title'=>'required|max:250','category_id'=>'required|integer','audience_id'=>'required|integer','idea'=>'required|max:10000','description'=>'required|max:30000','ai_usage'=>'nullable|string|max:5000','competition_history'=>'nullable|string|max:5000','new_development'=>'nullable|string|max:10000','explanation_token'=>'required|uuid','video_token'=>'required|uuid','explanation_content_pages'=>'required|integer|min:1|max:1000','explanation_pages_confirmed'=>'required|accepted','evidence_tokens'=>'nullable|array|max:'.SubmissionFiles::evidenceMax($competition),'evidence_tokens.*'=>'uuid|distinct',
  ] + ProjectMentors::rules();
  if($draft){
   foreach(['leader_name','leader_school','leader_phone','leader_email','leader_class','registration_letter_token','team_image_token','category_id','audience_id','idea','description','explanation_token','video_token','explanation_content_pages','explanation_pages_confirmed'] as $field){
    if(is_array($rules[$field]))$rules[$field][0]='nullable';
    else $rules[$field]=preg_replace('/^required/', 'nullable', $rules[$field]);
   }
   $rules['explanation_pages_confirmed']='sometimes|accepted';
   foreach(['mentors.*.name','mentors.*.unit','mentors.*.role'] as $field)$rules[$field]=array_map(fn($rule)=>str_starts_with($rule,'required_with:')?'nullable':$rule,$rules[$field]);
  }
  $d=$r->validate($rules, ['registration_letter_token.required' => 'Vui lòng tải lên công văn đăng ký dự thi.'] + ProjectMentors::messages());
  if(isset($d['category_id'])&&!$competition->categories->contains('id',(int)$d['category_id']))abort(422);
  if(isset($d['audience_id'])&&!$competition->audiences->contains('id',(int)$d['audience_id']))abort(422);
  if(isset($d['province_id'])&&!$competition->provinces()->whereKey($d['province_id'])->exists())abort(422);
  $storedPaths = [];
  try {
   $submitter = DB::transaction(function () use ($r, $competition, $tm, $quota, $d, $status, &$storedPaths) {
    $institution=$status==='submitted' ? $quota->reserve($competition,$d['audience_id'],$d['institution_id']??null) : (isset($d['audience_id'],$d['institution_id']) ? $quota->institution($competition,$competition->audiences->find($d['audience_id']),$d['institution_id']) : null);
    if($institution && !$institution->isProvince() && (int)$institution->parent_id!==(int)($d['province_id']??0))throw ValidationException::withMessages(['province_id'=>'Vui lòng chọn tỉnh thành của trường.']);
    if($status==='submitted' && $institution && !$institution->isProvince() && empty($d['province_id']))throw ValidationException::withMessages(['province_id'=>'Vui lòng chọn tỉnh thành.']);
    return $this->saveSubmission($r, $competition, $tm, $d, $institution, $storedPaths, $status);
   });
  } catch (\Throwable $exception) {
   if ($storedPaths) Storage::disk('public')->delete($storedPaths);
   throw $exception;
  }
  auth('submitter')->login($submitter);return redirect()->route('portal.projects')->with('success',$draft?'Đã lưu bản nháp. Bạn có thể hoàn thiện và nộp chính thức sau.':'Nộp dự án thành công. Tài khoản đã được tạo với email và số điện thoại của người đại diện.');
 }

 private function saveSubmission(Request $r, Competition $competition, CompetitionTableManager $tm, array $d, ?\App\Models\CompetitionInstitution $institution, array &$storedPaths, string $status): Submitter
 {
  $validLetter = !empty($d['registration_letter_token']) && TemporaryUpload::where('token', $d['registration_letter_token'])
   ->where('session_key', hash('sha256', $r->session()->token()))
   ->where('kind', 'registration_letter')->whereNull('consumed_at')->exists();
  if ($status==='submitted' && !$validLetter) {
   throw ValidationException::withMessages(['registration_letter_token' => 'Vui lòng tải lại công văn đăng ký dự thi.']);
  }
  $accountData=['name'=>$d['officer_name'],'position'=>$d['officer_position'],'unit'=>$d['officer_unit'],'email'=>strtolower(trim($d['officer_email'])),'phone'=>$d['officer_phone'],'password'=>Hash::make($d['officer_phone'])];
  $existing=Submitter::where('email',$accountData['email'])->first();$current=auth('submitter')->user();
  if($existing&&$existing->phone!==$accountData['phone'])throw ValidationException::withMessages(['officer_phone'=>'Email này đã tồn tại nhưng số điện thoại không khớp. Vui lòng kiểm tra lại số điện thoại.']);
  if($current&&$existing&&$current->id!==$existing->id)throw ValidationException::withMessages(['officer_email'=>'Email này đang thuộc một tài khoản khác.']);
  if($current){$current->update($accountData);$submitter=$current;}elseif($existing){$existing->update($accountData);$submitter=$existing;}else{$submitter=Submitter::create($accountData);}
  $projects=$tm->table($competition,'projects');$members=$tm->table($competition,'members');$documents=$tm->table($competition,'documents');
  $teamPath=isset($d['team_image_token'])?$this->consumeUpload($r,$d['team_image_token'],'team_image',"competitions/{$competition->id}/teams",$storedPaths)['path']:null;
  $baseRoundId=DB::table($tm->table($competition,'rounds'))->where('name','Vòng cơ sở')->value('id');
  $province=$institution?->isProvince()?$institution:$competition->provinces()->find($d['province_id']??$institution?->parent_id);
  $projectId=DB::table($projects)->insertGetId(['code'=>'DA-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),'title'=>$d['project_title'],'category_id'=>$d['category_id']??null,'audience_id'=>$d['audience_id']??null,'current_round_id'=>$baseRoundId,'summary'=>Str::limit($d['idea']??'',1000,''),'status'=>$status,'submitted_by'=>$submitter->id,'submitted_at'=>$status==='submitted'?now():null,'data'=>json_encode(['institution'=>$institution?->only(['id','name']),'province'=>$province?->only(['id','name']),'officer'=>['name'=>$d['officer_name'],'position'=>$d['officer_position'],'unit'=>$d['officer_unit'],'phone'=>$d['officer_phone'],'email'=>$d['officer_email']],'leader'=>['name'=>$d['leader_name']??null,'school'=>$d['leader_school']??null,'phone'=>$d['leader_phone']??null,'email'=>$d['leader_email']??null,'class'=>$d['leader_class']??null],'idea'=>$d['idea']??null,'description'=>$d['description']??null,'explanation_content_pages'=>$d['explanation_content_pages']??null,'explanation_pages_confirmed'=>!empty($d['explanation_pages_confirmed']),'additional_info'=>['ai_usage'=>$d['ai_usage']??null,'competition_history'=>$d['competition_history']??null,'new_development'=>$d['new_development']??null],'mentors'=>ProjectMentors::filledRows($d['mentors']??[]),'team_image'=>$teamPath,'project_images'=>[]],JSON_UNESCAPED_UNICODE),'created_at'=>now(),'updated_at'=>now()]);
  if(filled($d['leader_name']??null))DB::table($members)->insert(['project_id'=>$projectId,'name'=>$d['leader_name'],'email'=>$d['leader_email']??null,'phone'=>$d['leader_phone']??null,'role'=>'leader','data'=>json_encode(['school'=>$d['leader_school']??null,'class'=>$d['leader_class']??null],JSON_UNESCAPED_UNICODE),'created_at'=>now(),'updated_at'=>now()]);
  foreach($d['member_name']??[] as $i=>$name)if(filled($name))DB::table($members)->insert(['project_id'=>$projectId,'name'=>$name,'email'=>$d['member_email'][$i]??null,'phone'=>$d['member_phone'][$i]??null,'role'=>'member','data'=>json_encode(['class'=>$d['member_class'][$i]??null],JSON_UNESCAPED_UNICODE),'created_at'=>now(),'updated_at'=>now()]);
  if($validLetter){$letter = $this->consumeUpload($r, $d['registration_letter_token'], 'registration_letter', "competitions/{$competition->id}/projects/{$projectId}", $storedPaths);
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
  return $submitter;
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
