<?php
namespace App\Http\Controllers;
use App\Support\ProjectMentors;
use App\Models\Competition;use App\Services\CompetitionTableManager;use Illuminate\Http\Request;use Illuminate\Support\Facades\{Auth,DB,Storage};
class SubmitterPortalController extends Controller
{
 public const REVIEWED_LOCKED = 'Dự án đã được thẩm định, không thể sửa nữa.';

 public function teamImage(Competition $competition, int $project, CompetitionTableManager $tables)
 {
     $row = $this->editableProject($competition, $project, $tables)->first();
     abort_unless($row, 404);
     $path = json_decode($row->data, true)['team_image'] ?? null;
     if ($path && \App\Support\ProjectAttachment::isLink($path)) return redirect()->away(\App\Support\ProjectAttachment::url($path));
     $disk = Storage::disk('public');
     abort_unless($path && $disk->exists($path), 404);
     $mime = $disk->mimeType($path);
     abort_unless(is_string($mime) && str_starts_with($mime, 'image/') && $mime !== 'image/svg+xml', 404);

     return $disk->response($path, null, ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-cache']);
 }

 public function edit(Competition $competition, int $project, CompetitionTableManager $tables)
 {
     $p = $this->editableProject($competition, $project, $tables)->first();
     abort_unless($p, 404);
     abort_unless($competition->acceptsProjectEdits(), 403);
     if ($p->status === 'reviewed') {
         return redirect()->route('portal.show', [$competition, $project])->with('error', self::REVIEWED_LOCKED);
     }
     $p->data = json_decode($p->data, true);
     if(empty($p->data['province'])&&!empty($p->data['institution']['id'])){
         $linked=$competition->institutions()->find($p->data['institution']['id']);
         $province=$linked?->isProvince()?$linked:$competition->provinces()->find($linked?->parent_id);
         $p->data['province']=$province?->only(['id','name']);
     }
     $documents = DB::table($tables->table($competition, 'documents'))->where('project_id', $project)->orderBy('id')->get();
     $members = DB::table($tables->table($competition, 'members'))->where('project_id', $project)->where('role', 'member')
         ->orderBy('id')->get()->map(fn ($member) => [
             'name' => $member->name, 'email' => $member->email, 'phone' => $member->phone,
             'class' => json_decode($member->data, true)['class'] ?? '',
         ])->all();

     return view('portal.edit', compact('competition', 'p', 'documents', 'members'));
 }

 public function update(Request $request, Competition $competition, int $project, CompetitionTableManager $tables, \App\Services\SubmittedProjectEditor $editor)
 {
     $query = $this->editableProject($competition, $project, $tables);
     abort_unless($query->exists(), 404);
     abort_unless($competition->acceptsProjectEdits(), 403);
     $current=$query->first();
     if ($current->status === 'reviewed') {
         return redirect()->route('portal.show', [$competition, $project])->with('error', self::REVIEWED_LOCKED);
     }
     $status=$request->validate(['status'=>['required',\Illuminate\Validation\Rule::in(['draft','submitted'])]])['status'];
     $draft=$status==='draft';
     $rules=[
         'title' => 'required|string|max:250',
         'category_id' => ($draft?'nullable':'required').'|integer',
         'audience_id' => ($draft?'nullable':'required').'|integer',
         'institution_id' => 'nullable|integer',
         'province_id' => 'nullable|integer',
         'idea' => ($draft?'nullable':'required').'|string|max:10000',
         'description' => ($draft?'nullable':'required').'|string|max:30000',
         'ai_usage' => 'nullable|string|max:5000',
         'competition_history' => 'nullable|string|max:5000',
         'new_development' => 'nullable|string|max:10000',
         'explanation_content_pages' => ($draft?'nullable':'required').'|integer|min:1|max:1000',
         'explanation_pages_confirmed' => ($draft?'sometimes':'required').'|accepted',
     ] + $editor->rules() + ProjectMentors::rules();
     if($draft)foreach(['leader.name','leader.school','leader.phone','leader.email','leader.class'] as $field)$rules[$field]=str_replace('required_with:leader','nullable',$rules[$field]);
     if($draft)foreach(['mentors.*.name','mentors.*.unit','mentors.*.role'] as $field)$rules[$field]=array_map(fn($rule)=>str_starts_with($rule,'required_with:')?'nullable':$rule,$rules[$field]);
     $fields = $request->validate($rules, ProjectMentors::messages());
     $fields['status']=$status;

     $category = $competition->categories->find($fields['category_id']??null);
     $audience = $competition->audiences->find($fields['audience_id']??null);
     $errors = [];
     if ((!$draft || filled($fields['category_id']??null)) && !$category) $errors['category_id'] = 'Vui lòng chọn lĩnh vực thuộc cuộc thi này.';
     if ((!$draft || filled($fields['audience_id']??null)) && !$audience) $errors['audience_id'] = 'Vui lòng chọn đối tượng thuộc cuộc thi này.';
     if ($errors) throw \Illuminate\Validation\ValidationException::withMessages($errors);
     if(isset($fields['province_id'])&&!$competition->provinces()->whereKey($fields['province_id'])->exists())$errors['province_id']='Tỉnh thành không hợp lệ.';
     if($audience && $audience->institutionGroup()!=='school' && !$draft && empty($fields['province_id']))$errors['province_id']='Vui lòng chọn tỉnh thành.';
     if($errors)throw \Illuminate\Validation\ValidationException::withMessages($errors);

     if(!$draft){
         $data=json_decode($current->data?:'{}',true)?:[];
         $leader=$fields['leader']??($data['leader']??[]);
         foreach(['name','school','phone','email','class'] as $key)if(blank($leader[$key]??null))$errors['leader.'.$key]='Vui lòng điền đủ thông tin trưởng nhóm.';
         if(empty($fields['team_image_token'])&&empty($data['team_image']))$errors['team_image_token']='Vui lòng tải ảnh đội thi.';
         $documents=DB::table($tables->table($competition,'documents'))->where('project_id',$project)->get();
         $removed=collect($fields['remove_documents']??[]);
         if(empty($fields['registration_letter_token'])&&!$documents->contains(fn($doc)=>str_starts_with($doc->name,RegistrationLetterController::NAME_PREFIX)&&!$removed->contains($doc->id)))$errors['registration_letter_token']='Vui lòng tải công văn đăng ký dự thi.';
         foreach(['explanation','video'] as $kind)if(empty($fields[$kind.'_token'])&&!$documents->contains(fn($doc)=>\App\Support\SubmissionFiles::type($doc)===$kind&&!$removed->contains($doc->id)))$errors[$kind.'_token']='Vui lòng tải '.($kind==='video'?'video thuyết minh':'thuyết minh').'.';
         if($errors)throw \Illuminate\Validation\ValidationException::withMessages($errors);
     }

     $editor->save($request, $competition, $project, $fields, function (array $data) use ($query, $fields, $status, $current) {
         $data['idea'] = $fields['idea']??null;
         $data['description'] = $fields['description']??null;
         $data['explanation_content_pages'] = $fields['explanation_content_pages']??null;
         $data['explanation_pages_confirmed'] = !empty($fields['explanation_pages_confirmed']);
         $data['additional_info'] = [
             'ai_usage'=>$fields['ai_usage']??null,
             'competition_history'=>$fields['competition_history']??null,
             'new_development'=>$fields['new_development']??null,
         ];
         if (array_key_exists('mentors', $fields)) {
             $data['mentors'] = ProjectMentors::filledRows($fields['mentors']);
         }
         $query->update([
             'title' => $fields['title'],
             'category_id' => $fields['category_id']??null,
             'audience_id' => $fields['audience_id']??null,
             'summary' => \Illuminate\Support\Str::limit($fields['idea']??'', 1000, ''),
             'status'=>$status,
             'submitted_at'=>$status!=='draft'?($current->submitted_at??now()):null,
             'data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
             'updated_at' => now(),
         ]);
     });

     return redirect()->route('portal.show', [$competition, $project])->with('success', $status==='draft'?'Đã lưu bản nháp.':'Đã cập nhật dự án.');
 }

 private function editableProject(Competition $competition, int $project, CompetitionTableManager $tables): \Illuminate\Database\Query\Builder
 {
     return DB::table($tables->table($competition, 'projects'))
         ->where('id', $project)
         ->where('submitted_by', auth('submitter')->id())
         ->where('status', '!=', 'hidden');
 }

 public function login(){return view('portal.login');}
 public function authenticate(Request $r){$c=$r->validate(['email'=>'required|email','password'=>'required']);if(Auth::guard('submitter')->attempt($c,$r->boolean('remember'))){$r->session()->regenerate();return redirect()->route('portal.projects');}return back()->withErrors(['email'=>'Email hoặc số điện thoại không chính xác.'])->onlyInput('email');}
 public function index(CompetitionTableManager $tm){$projects=collect();foreach(Competition::all() as $c){$table=$tm->table($c,'projects');if(!\Schema::hasTable($table))continue;foreach(DB::table($table)->where('submitted_by',auth('submitter')->id())->where('status','!=','hidden')->latest('id')->get() as $p){$p->competition=$c;$p->data=json_decode($p->data,true);$projects->push($p);}}return view('portal.projects',compact('projects'));}
 public function show(Competition $competition,int $project,CompetitionTableManager $tm){$p=DB::table($tm->table($competition,'projects'))->where('id',$project)->where('submitted_by',auth('submitter')->id())->where('status','!=','hidden')->first();abort_unless($p,404);$p->data=json_decode($p->data,true);$docs=DB::table($tm->table($competition,'documents'))->where('project_id',$p->id)->get();$members=DB::table($tm->table($competition,'members'))->where('project_id',$p->id)->orderBy('id')->get()->map(function($member){$member->data=json_decode($member->data,true);return $member;});$category=$competition->categories()->find($p->category_id);$audience=$competition->audiences()->find($p->audience_id);return view('portal.show',compact('competition','p','docs','members','category','audience'));}
 public function logout(Request $r){Auth::guard('submitter')->logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('portal.login');}
}
