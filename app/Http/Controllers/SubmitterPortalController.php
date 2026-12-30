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
     $editable = \App\Services\ProjectReviews::canEdit($competition, $p);
     if (!$editable && $p->status === 'reviewed') {
         return redirect()->route('portal.show', [$competition, $project])->with('error', self::REVIEWED_LOCKED);
     }
     abort_unless($editable, 403);
     $p->data = json_decode($p->data, true);
     if(empty($p->data['province'])&&!empty($p->data['institution']['id'])){
         $linked=$competition->institutions()->find($p->data['institution']['id']);
         $province=$linked?->isProvince()?$linked:$competition->provinces()->find($linked?->parent_id);
         $p->data['province']=$province?->only(['id','name']);
     }
     $documents = DB::table($tables->table($competition, 'documents'))->where('project_id', $project)->orderBy('id')->get();
     $members = DB::table($tables->table($competition, 'members'))->where('project_id', $project)->where('role', 'member')
         ->orderBy('id')->get()->map(fn ($member) => \App\Support\ProjectMembers::formRow($member))->all();

     // A project keeps the audience and unit chosen when it was submitted; a draft without one takes them from the officer's info.
     $audienceChoices = $p->audience_id ? collect() : $competition->audiences->whereIn('id', \App\Support\OfficerAudiences::idsByName($competition, auth('submitter')->user()->audiences));

     $review = \App\Models\ProjectReview::with('events')->where('competition_id', $competition->id)->where('project_id', $p->id)->first();
     return view('portal.edit', compact('competition', 'p', 'documents', 'members', 'audienceChoices', 'review'));
 }

 /**
  * The project's audience, unit and province are not edited here: they are kept from the submission,
  * or, for a draft that has none yet, taken from the officer's info (Thông tin cán bộ).
  */
 private function fixedAudience(Competition $competition, object $current, array $fields, bool $draft): array
 {
     $data = json_decode($current->data ?: '{}', true) ?: [];
     if ($current->audience_id) {
         $fields['audience_id'] = (int) $current->audience_id;
         $fields['institution_id'] = $data['institution']['id'] ?? null;
         $fields['province_id'] = $data['province']['id'] ?? null;
         return $fields;
     }
     $account = auth('submitter')->user();
     $ids = \App\Support\OfficerAudiences::idsByName($competition, $account->audiences);
     $requested = isset($fields['audience_id']) ? (int) $fields['audience_id'] : null;
     $fields['audience_id'] = count($ids) === 1 ? $ids[0] : (in_array($requested, $ids, true) ? $requested : null);
     if (!$fields['audience_id'] && !$draft) {
         throw \Illuminate\Validation\ValidationException::withMessages(['audience_id' => $ids
             ? 'Vui lòng chọn đối tượng dự thi của dự án.'
             : 'Vui lòng cập nhật đối tượng dự thi trong Thông tin cán bộ trước khi nộp.']);
     }
     $institution = $competition->institutions->find(\App\Support\OfficerAudiences::institutionId($competition, $account));
     $fields['institution_id'] = $institution?->id;
     $fields['province_id'] = $institution ? ($institution->isProvince() ? $institution->id : $institution->parent_id) : null;
     return $fields;
 }

 public function update(Request $request, Competition $competition, int $project, CompetitionTableManager $tables, \App\Services\SubmittedProjectEditor $editor)
 {
     $query = $this->editableProject($competition, $project, $tables);
     abort_unless($query->exists(), 404);
     $current=$query->first();
     $editable = \App\Services\ProjectReviews::canEdit($competition, $current);
     if (!$editable && $current->status === 'reviewed') {
         return redirect()->route('portal.show', [$competition, $project])->with('error', self::REVIEWED_LOCKED);
     }
     abort_unless($editable, 403);
     // Bổ sung hồ sơ khi đang thẩm định: kiểm tra như nộp chính thức và giữ trạng thái "Thẩm định".
     $supplementing = $current->status === 'reviewed';
     $status=$request->validate(['status'=>['required',\Illuminate\Validation\Rule::in(['draft','submitted'])]])['status'];
     if ($supplementing) $status = 'submitted';
     $draft=$status==='draft';
     $rules=[
         'title' => 'required|string|max:250',
         'category_id' => ($draft?'nullable':'required').'|integer',
         'audience_id' => 'nullable|integer',
         'idea' => ($draft?'nullable':'required').'|string|max:10000',
         'description' => ($draft?'nullable':'required').'|string|max:30000',
         'ai_usage' => 'nullable|string|max:5000',
         'competition_history' => 'nullable|string|max:5000',
         'new_development' => 'nullable|string|max:10000',
         'explanation_content_pages' => ($draft?'nullable':'required').'|integer|min:1|max:1000',
         'minor_confirmation' => 'nullable|boolean',
     ] + $editor->rules() + ProjectMentors::rules(!$draft) + \App\Support\ProjectMembers::rules(!$draft);
     $request->merge(['members'=>\App\Support\ProjectMembers::withoutBlankRows($request->input('members'))]);
     if($draft)foreach(['leader.name','leader.school','leader.phone','leader.email','leader.class','leader.birth_date'] as $field)$rules[$field]=str_replace('required_with:leader','nullable',$rules[$field]);
     if($draft)foreach(['mentors.*.name','mentors.*.unit','mentors.*.role'] as $field)$rules[$field]=array_map(fn($rule)=>str_starts_with($rule,'required_with:')?'nullable':$rule,$rules[$field]);
     $fields = $request->validate($rules, ProjectMentors::messages() + \App\Support\ProjectMembers::messages());
     $fields['status']=$status;
     $fields=$this->fixedAudience($competition,$current,$fields,$draft);

     $category = $competition->categories->find($fields['category_id']??null);
     $audience = $competition->audiences->find($fields['audience_id']??null);
     $errors = [];
     if ((!$draft || filled($fields['category_id']??null)) && !$category) $errors['category_id'] = 'Vui lòng chọn lĩnh vực thuộc cuộc thi này.';
     if ((!$draft || filled($fields['audience_id']??null)) && !$audience) $errors['audience_id'] = 'Vui lòng chọn đối tượng thuộc cuộc thi này.';
     if ($errors) throw \Illuminate\Validation\ValidationException::withMessages($errors);
     if(isset($fields['province_id'])&&!$competition->provinces()->whereKey($fields['province_id'])->exists())$errors['province_id']='Tỉnh thành không hợp lệ.';
     if($audience && $audience->requiresInstitution() && $audience->institutionGroup()!=='school' && !$draft && empty($fields['province_id']))$errors['province_id']='Vui lòng chọn tỉnh thành.';
     if($errors)throw \Illuminate\Validation\ValidationException::withMessages($errors);

     if(!$draft){
         $data=json_decode($current->data?:'{}',true)?:[];
         $leader=$fields['leader']??($data['leader']??[]);
         foreach(['name','school','class','birth_date'] as $key)if(blank($leader[$key]??null))$errors['leader.'.$key]='Vui lòng điền đủ thông tin trưởng nhóm.';
         $memberBirths=isset($fields['edit_members'])?array_column($fields['members']??[],'birth_date'):DB::table($tables->table($competition,'members'))->where('project_id',$project)->where('role','member')->pluck('data')->map(fn($row)=>(json_decode($row?:'{}',true)?:[])['birth_date']??null)->all();
         if(empty($fields['minor_confirmation'])&&\App\Support\MinorConfirmation::needed([$leader['birth_date']??null,...$memberBirths]))$errors['minor_confirmation']=\App\Support\MinorConfirmation::MESSAGE;
         if(empty($fields['team_image_token'])&&empty($data['team_image']))$errors['team_image_token']='Vui lòng tải ảnh đội thi.';
         $documents=DB::table($tables->table($competition,'documents'))->where('project_id',$project)->get();
         $removed=collect($fields['remove_documents']??[]);
         if(empty($fields['registration_letter_token'])&&!$documents->contains(fn($doc)=>str_starts_with($doc->name,RegistrationLetterController::NAME_PREFIX)&&!$removed->contains($doc->id)))$errors['registration_letter_token']='Vui lòng tải công văn đăng ký dự thi.';
         foreach(['explanation','video'] as $kind)if(empty($fields[$kind.'_token'])&&!$documents->contains(fn($doc)=>\App\Support\SubmissionFiles::type($doc)===$kind&&!$removed->contains($doc->id)))$errors[$kind.'_token']='Vui lòng tải '.($kind==='video'?'video thuyết minh':'thuyết minh').'.';
         if($errors)throw \Illuminate\Validation\ValidationException::withMessages($errors);
     }

     $activity = app(\App\Services\ProjectActivityLog::class);
     $before = $activity->snapshot($competition, $project);
     $editor->save($request, $competition, $project, $fields, function (array $data) use ($query, $fields, $status, $current, $supplementing) {
         $data['idea'] = $fields['idea']??null;
         $data['description'] = $fields['description']??null;
         $data['explanation_content_pages'] = $fields['explanation_content_pages']??null;
         if (array_key_exists('minor_confirmation', $fields)) $data['minor_confirmation'] = !empty($fields['minor_confirmation']);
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
             'status'=>$supplementing?'reviewed':$status,
             'submitted_at'=>$status!=='draft'?($current->submitted_at??now()):null,
             'data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
             'updated_at' => now(),
         ]);
     });

     $activity->recordEdit($competition, $project, $before, $supplementing ? 'Người nộp bổ sung hồ sơ' : 'Người nộp sửa hồ sơ', 'submitter');
     if($status!=='draft')app(\App\Services\ProjectReviews::class)->markSupplemented($competition,$project);
     return redirect()->route('portal.show', [$competition, $project])->with('success', $status==='draft'?'Đã lưu bản nháp.':'Đã cập nhật dự án.');
 }

 public const DELETABLE_STATUSES = ['draft', 'submitted'];
 public const DELETE_LOCKED = 'Dự án đã được thẩm định, không thể xóa.';

 public function destroy(Competition $competition, int $project, CompetitionTableManager $tables)
 {
     $projectsTable = $tables->table($competition, 'projects');
     $competitionDirectory = "competitions/{$competition->id}";
     $projectDirectory = "{$competitionDirectory}/projects/{$project}";

     $error = DB::transaction(function () use ($competition, $project, $tables, $projectsTable, $competitionDirectory, $projectDirectory) {
         $row = $this->editableProject($competition, $project, $tables)->lockForUpdate()->first();
         abort_unless($row, 404);
         if (!in_array($row->status, self::DELETABLE_STATUSES, true) || \App\Services\ProjectReviews::for($competition, $project)?->decision) return self::DELETE_LOCKED;
         if (DB::table($tables->table($competition, 'scores'))->where('project_id', $project)->exists()) return 'Dự án đã có điểm chấm, không thể xóa.';

         // Mọi tài liệu (thuyết minh, công văn, video, minh chứng...) dù nằm ở đâu trên ổ lưu trữ.
         $documents = DB::table($tables->table($competition, 'documents'))->where('project_id', $project)->get(['disk', 'path']);
         // Ảnh đội / ảnh dự án nằm ngoài thư mục dự án, chỉ xóa ảnh thuộc cuộc thi này.
         $data = json_decode($row->data ?: '{}', true) ?: [];
         $images = collect((array) ($data['project_images'] ?? []))->push($data['team_image'] ?? null)
             ->filter(fn ($path) => is_string($path) && preg_match('~^'.preg_quote($competitionDirectory, '~').'/(?:teams|projects/images)/[a-zA-Z0-9][a-zA-Z0-9._-]*$~D', $path))
             ->unique()->values();

         $activity = app(\App\Services\ProjectActivityLog::class);
         $activity->recordDelete($competition, $project, $activity->snapshot($competition, $project), 'submitter');
         DB::table($projectsTable)->where('id', $project)->delete();

         DB::afterCommit(function () use ($documents, $images, $projectsTable, $projectDirectory) {
             $cleanups = [
                 fn () => Storage::disk('public')->deleteDirectory($projectDirectory),
                 function () use ($documents) {
                     foreach ($documents as $document) \App\Support\ProjectAttachment::delete($document->disk ?: 'public', $document->path);
                     return true;
                 },
                 function () use ($images, $projectsTable) {
                     $paths = $images->reject(fn (string $path) => DB::table($projectsTable)
                         ->where('data->team_image', $path)->orWhereJsonContains('data->project_images', $path)->exists())->all();
                     return $paths === [] || Storage::disk('public')->delete($paths);
                 },
             ];
             foreach ($cleanups as $cleanup) {
                 try {
                     if (!$cleanup()) throw new \RuntimeException('Không thể dọn tệp dự án tại '.$projectDirectory);
                 } catch (\Throwable $exception) {
                     report($exception);
                 }
             }
         });

         return null;
     });
     if ($error) return redirect()->route('portal.projects')->with('error', $error);

     return redirect()->route('portal.projects')->with('success', 'Đã xóa dự án và toàn bộ tệp đính kèm.');
 }

 private function editableProject(Competition $competition, int $project, CompetitionTableManager $tables): \Illuminate\Database\Query\Builder
 {
     return DB::table($tables->table($competition, 'projects'))
         ->where('id', $project)
         ->where('submitted_by', auth('submitter')->id())
         ->where('status', '!=', 'hidden');
 }

 public function login(){if(!\App\Support\OfficerPortal::loginEnabled())return redirect(\App\Support\OfficerPortal::guestUrl());return view('portal.login');}
 public function authenticate(Request $r,\App\Services\OfficerAccount $officer){if(!\App\Support\OfficerPortal::loginEnabled())return redirect(\App\Support\OfficerPortal::guestUrl());$c=$r->validate(['email'=>'required|email','password'=>'required']);if(Auth::guard('submitter')->attempt($c,$r->boolean('remember'))){$r->session()->regenerate();if(!$officer->hasLetter(Auth::guard('submitter')->user()))return redirect()->route('portal.letter');return redirect()->intended(route('portal.projects'));}return back()->withErrors(['email'=>'Email hoặc mật khẩu không chính xác.'])->onlyInput('email');}
 public function index(CompetitionTableManager $tm){$projects=collect();foreach(Competition::all() as $c){$table=$tm->table($c,'projects');if(!\Schema::hasTable($table))continue;foreach(DB::table($table)->where('submitted_by',auth('submitter')->id())->where('status','!=','hidden')->latest('id')->get() as $p){$p->competition=$c;$p->data=json_decode($p->data,true);$p->review=\App\Services\ProjectReviews::for($c,(int)$p->id);$p->can_edit=\App\Services\ProjectReviews::canEdit($c,$p);$projects->push($p);}}$hasLetter=app(\App\Services\OfficerAccount::class)->hasLetter(auth('submitter')->user());return view('portal.projects',compact('projects','hasLetter'));}
 public function show(Competition $competition,int $project,CompetitionTableManager $tm){$p=DB::table($tm->table($competition,'projects'))->where('id',$project)->where('submitted_by',auth('submitter')->id())->where('status','!=','hidden')->first();abort_unless($p,404);$p->data=json_decode($p->data,true);$docs=DB::table($tm->table($competition,'documents'))->where('project_id',$p->id)->get();$members=DB::table($tm->table($competition,'members'))->where('project_id',$p->id)->orderBy('id')->get()->map(function($member){$member->data=json_decode($member->data,true);return $member;});$category=$competition->categories()->find($p->category_id);$audience=$competition->audiences()->find($p->audience_id);$review=\App\Models\ProjectReview::with('events')->where('competition_id',$competition->id)->where('project_id',$p->id)->first();$canEdit=\App\Services\ProjectReviews::canEdit($competition,$p);return view('portal.show',compact('competition','p','docs','members','category','audience','review','canEdit'));}
 public function logout(Request $r){Auth::guard('submitter')->logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect(\App\Support\OfficerPortal::guestUrl());}
}
