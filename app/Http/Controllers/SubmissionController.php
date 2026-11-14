<?php
namespace App\Http\Controllers;
use App\Models\{Competition,Submitter,TemporaryUpload};
use App\Services\CompetitionTableManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubmissionController extends Controller
{
 public function index(){return view('submissions.index',['competitions'=>Competition::with('image')->where('is_active',true)->where('submission_starts_at','<=',now())->where('submission_ends_at','>=',now())->latest()->get()]);}
 public function create(Competition $competition,CompetitionTableManager $tm){abort_unless($competition->is_active&&now()->between($competition->submission_starts_at,$competition->submission_ends_at),404);$account=auth('submitter')->user();$defaults=$account?['name'=>$account->name,'position'=>$account->position,'unit'=>$account->unit,'phone'=>$account->phone,'email'=>$account->email]:[];if($account&&(!filled($defaults['position'])||!filled($defaults['unit']))){$last=DB::table($tm->table($competition,'projects'))->where('submitted_by',$account->id)->latest('id')->first();$officer=$last?json_decode($last->data,true)['officer']??[]:[];$defaults['position']=$defaults['position']?:($officer['position']??null);$defaults['unit']=$defaults['unit']?:($officer['unit']??null);}return view('submissions.create',['competition'=>$competition->load(['categories','audiences']),'officerDefaults'=>$defaults]);}
 public function checkOfficer(Request $r)
 {
  $d=$r->validate(['email'=>['required','email:rfc','max:190'],'phone'=>['required','regex:/^0[0-9]{9}$/']]);
  $email=strtolower(trim($d['email']));$existing=Submitter::where('email',$email)->first();
  if($existing&&$existing->phone!==$d['phone'])return response()->json(['valid'=>false,'field'=>'officer_phone','message'=>'Email này đã tồn tại nhưng số điện thoại không khớp. Vui lòng kiểm tra lại số điện thoại.'],422);
  return response()->json(['valid'=>true,'existing'=>(bool)$existing]);
 }
 public function store(Request $r,Competition $competition,CompetitionTableManager $tm){abort_unless($competition->is_active&&now()->between($competition->submission_starts_at,$competition->submission_ends_at),403);
  $d=$r->validate([
   'officer_name'=>'required|max:150','officer_position'=>'required|max:150','officer_unit'=>'required|max:200','officer_phone'=>['required','regex:/^0[0-9]{9}$/'],'officer_email'=>['required','email:rfc','max:190'],
   'leader_name'=>'required|max:150','leader_school'=>'required|max:200','leader_phone'=>['required','regex:/^0[0-9]{9}$/'],'leader_email'=>'required|email:rfc|max:190','leader_class'=>'required|max:100',
   'member_name'=>'nullable|array|max:20','member_name.*'=>'nullable|max:150','member_phone.*'=>'nullable|max:30','member_email.*'=>'nullable|email|max:190','member_class.*'=>'nullable|max:100',
   'team_image_token'=>'required|uuid','project_title'=>'required|max:250','category_id'=>'required|integer','audience_id'=>'required|integer','idea'=>'required|max:10000','description'=>'required|max:30000','project_image_tokens'=>'nullable|array|max:10','project_image_tokens.*'=>'uuid','document_tokens'=>'nullable|array|max:15','document_tokens.*'=>'uuid',
  ]);
  abort_unless($competition->categories->contains('id',(int)$d['category_id'])&&$competition->audiences->contains('id',(int)$d['audience_id']),422);
  $accountData=['name'=>$d['officer_name'],'position'=>$d['officer_position'],'unit'=>$d['officer_unit'],'email'=>strtolower(trim($d['officer_email'])),'phone'=>$d['officer_phone'],'password'=>Hash::make($d['officer_phone'])];
  $existing=Submitter::where('email',$accountData['email'])->first();$current=auth('submitter')->user();
  if($existing&&$existing->phone!==$accountData['phone'])throw ValidationException::withMessages(['officer_phone'=>'Email này đã tồn tại nhưng số điện thoại không khớp. Vui lòng kiểm tra lại số điện thoại.']);
  if($current&&$existing&&$current->id!==$existing->id)throw ValidationException::withMessages(['officer_email'=>'Email này đang thuộc một tài khoản khác.']);
  if($current){$current->update($accountData);$submitter=$current;}elseif($existing){$existing->update($accountData);$submitter=$existing;}else{$submitter=Submitter::create($accountData);}
  $projects=$tm->table($competition,'projects');$members=$tm->table($competition,'members');$documents=$tm->table($competition,'documents');
  $teamPath=$this->consumeUpload($r,$d['team_image_token'],'team_image',"competitions/{$competition->id}/teams")['path'];
  $projectImagePaths=[];foreach($d['project_image_tokens']??[] as $token)$projectImagePaths[]=$this->consumeUpload($r,$token,'project_image',"competitions/{$competition->id}/projects/images")['path'];
  $projectId=DB::table($projects)->insertGetId(['code'=>'DA-'.now()->format('ymd').'-'.strtoupper(Str::random(6)),'title'=>$d['project_title'],'category_id'=>$d['category_id'],'audience_id'=>$d['audience_id'],'summary'=>Str::limit($d['idea'],1000,''),'status'=>'submitted','submitted_by'=>$submitter->id,'submitted_at'=>now(),'data'=>json_encode(['officer'=>['name'=>$d['officer_name'],'position'=>$d['officer_position'],'unit'=>$d['officer_unit'],'phone'=>$d['officer_phone'],'email'=>$d['officer_email']],'leader'=>['name'=>$d['leader_name'],'school'=>$d['leader_school'],'phone'=>$d['leader_phone'],'email'=>$d['leader_email'],'class'=>$d['leader_class']],'idea'=>$d['idea'],'description'=>$d['description'],'team_image'=>$teamPath,'project_images'=>$projectImagePaths],JSON_UNESCAPED_UNICODE),'created_at'=>now(),'updated_at'=>now()]);
  DB::table($members)->insert(['project_id'=>$projectId,'name'=>$d['leader_name'],'email'=>$d['leader_email'],'phone'=>$d['leader_phone'],'role'=>'leader','data'=>json_encode(['school'=>$d['leader_school'],'class'=>$d['leader_class']],JSON_UNESCAPED_UNICODE),'created_at'=>now(),'updated_at'=>now()]);
  foreach($d['member_name']??[] as $i=>$name)if(filled($name))DB::table($members)->insert(['project_id'=>$projectId,'name'=>$name,'email'=>$d['member_email'][$i]??null,'phone'=>$d['member_phone'][$i]??null,'role'=>'member','data'=>json_encode(['class'=>$d['member_class'][$i]??null],JSON_UNESCAPED_UNICODE),'created_at'=>now(),'updated_at'=>now()]);
  foreach($d['document_tokens']??[] as $token){$file=$this->consumeUpload($r,$token,'document',"competitions/{$competition->id}/projects/{$projectId}");DB::table($documents)->insert(['project_id'=>$projectId,'name'=>$file['name'],'path'=>$file['path'],'disk'=>'public','mime_type'=>$file['mime'],'size'=>$file['size'],'created_at'=>now(),'updated_at'=>now()]);}
  auth('submitter')->login($submitter);return redirect()->route('portal.projects')->with('success','Nộp dự án thành công. Tài khoản đã được tạo với email và số điện thoại của người đại diện.');
 }
 private function consumeUpload(Request $request,string $token,string $kind,string $directory):array
 {
  $key=hash('sha256',$request->session()->token());$upload=TemporaryUpload::where('token',$token)->where('session_key',$key)->where('kind',$kind)->whereNull('consumed_at')->firstOrFail();abort_if($upload->size>524288000,422,'File không được vượt quá 500MB.');$extension=pathinfo($upload->original_name,PATHINFO_EXTENSION);$path=$directory.'/'.Str::uuid().($extension?'.'.Str::lower($extension):'');$stream=fopen(Storage::disk('local')->path($upload->path),'rb');try{Storage::disk('public')->writeStream($path,$stream);}finally{if(is_resource($stream))fclose($stream);}Storage::disk('local')->delete($upload->path);$upload->update(['consumed_at'=>now()]);return ['path'=>$path,'name'=>$upload->original_name,'mime'=>$upload->mime_type,'size'=>$upload->size];
 }
}
