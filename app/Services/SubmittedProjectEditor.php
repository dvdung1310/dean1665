<?php

namespace App\Services;

use App\Http\Controllers\RegistrationLetterController;
use App\Models\Competition;
use App\Models\TemporaryUpload;
use App\Support\SubmissionFiles;
use Illuminate\Http\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubmittedProjectEditor
{
    public function __construct(
        private CompetitionTableManager $tables,
        private CompetitionProjectQuota $quota,
    ) {}

    public function rules(): array
    {
        return [
            'leader' => 'sometimes|required|array:name,school,phone,email,class',
            'leader.name' => 'required_with:leader|string|max:150',
            'leader.school' => 'required_with:leader|string|max:200',
            'leader.phone' => ['required_with:leader', 'regex:/^0[0-9]{9}$/'],
            'leader.email' => 'required_with:leader|email:rfc|max:190',
            'leader.class' => 'required_with:leader|string|max:100',
            'edit_members' => 'sometimes|accepted',
            'members' => 'nullable|array|max:20',
            'members.*' => 'array:name,phone,email,class',
            'members.*.name' => 'required|string|max:150',
            'members.*.phone' => 'nullable|string|max:30',
            'members.*.email' => 'nullable|email|max:190',
            'members.*.class' => 'nullable|string|max:100',
            'team_image_token' => 'nullable|uuid',
            'project_image_tokens' => 'prohibited',
            'remove_images' => 'prohibited',
            'registration_letter_token' => 'nullable|uuid',
            'explanation_token' => 'nullable|uuid',
            'video_token' => 'nullable|uuid',
            'evidence_tokens' => 'nullable|array|max:20',
            'evidence_tokens.*' => 'uuid|distinct',
            'remove_team_image' => 'sometimes|accepted',
            'remove_documents' => 'nullable|array',
            'remove_documents.*' => 'integer|distinct',
        ];
    }

    public function save(Request $request, Competition $competition, int $project, array $fields, callable $updateProject): void
    {
        $newPaths = $temporaryPaths = $removedPaths = [];
        $sessionKey = hash('sha256', $request->session()->token());
        try {
            DB::transaction(function () use ($competition, $project, $fields, $updateProject, $sessionKey, &$newPaths, &$temporaryPaths, &$removedPaths) {
                $row = DB::table($this->tables->table($competition, 'projects'))
                    ->where('id', $project)->where('submitted_by', auth('submitter')->id())
                    ->where('status', '!=', 'hidden')->lockForUpdate()->first();
                abort_unless($row, 404);
                abort_if($row->status === 'reviewed', 403, \App\Http\Controllers\SubmitterPortalController::REVIEWED_LOCKED);
                $institution =($fields['status']??'submitted')==='draft'
                    ? (isset($fields['audience_id'],$fields['institution_id']) ? $this->quota->institution($competition,$competition->audiences()->findOrFail($fields['audience_id']),$fields['institution_id']) : null)
                    : $this->quota->reserve($competition, $fields['audience_id'], $fields['institution_id'] ?? null, $row);
                if($institution && !$institution->isProvince() && (int)$institution->parent_id!==(int)($fields['province_id']??0)){
                    $this->invalid('province_id','Vui lòng chọn tỉnh thành của trường.');
                }
                abort_unless($competition->fresh()?->acceptsProjectEdits(), 403);

                $data = json_decode($row->data, true) ?? [];
                $data['institution'] = $institution?->only(['id', 'name']);
                $province=$institution?->isProvince()?$institution:$competition->provinces()->find($fields['province_id']??$institution?->parent_id);
                $data['province']=$province?->only(['id','name']);
                $documents = DB::table($this->tables->table($competition, 'documents'))->where('project_id', $project);
                $existingDocuments = $documents->get();
                $letters = $existingDocuments->filter(fn ($doc) => SubmissionFiles::type($doc)==='registration_letter');
                $removed = $existingDocuments->whereIn('id', $fields['remove_documents'] ?? []);
                if (!empty($fields['registration_letter_token'])) $removed = $removed->merge($letters)->unique('id');

                foreach (['explanation','video'] as $kind) {
                    if (!empty($fields[$kind.'_token'])) {
                        $removed = $removed->merge($existingDocuments->filter(fn ($doc) => SubmissionFiles::type($doc)===$kind))->unique('id');
                    }
                }

                $evidence = $existingDocuments->filter(fn ($doc) => SubmissionFiles::type($doc)==='evidence');
                $existingCount = $evidence->count();
                $documentCount = $evidence->whereNotIn('id', $removed->pluck('id'))->count() + count($fields['evidence_tokens'] ?? []);
                if ($documentCount > max(SubmissionFiles::evidenceMax($competition), $existingCount)) $this->invalid('evidence_tokens', 'Số minh chứng vượt quá giới hạn của cuộc thi.');
                $newEvidence = TemporaryUpload::whereIn('token',$fields['evidence_tokens']??[])->where('session_key',$sessionKey)->where('kind','evidence')->whereNull('consumed_at')->get();
                if($newEvidence->count()!==count($fields['evidence_tokens']??[]))$this->invalid('evidence_tokens','Vui lòng tải lại minh chứng.');
                $remainingBytes=$evidence->whereNotIn('id',$removed->pluck('id'))->sum('size')+$newEvidence->sum('size');
                if($remainingBytes>SubmissionFiles::evidenceBytes($competition))$this->invalid('evidence_tokens','Tổng dung lượng minh chứng vượt quá giới hạn của cuộc thi.');
                if(($fields['status']??'submitted')!=='draft')foreach(['explanation','video'] as $kind){
                    if(empty($fields[$kind.'_token'])&&!$existingDocuments->contains(fn($doc)=>SubmissionFiles::type($doc)===$kind&&!$removed->contains('id',$doc->id)))$this->invalid($kind.'_token','Vui lòng tải tệp '.($kind==='video'?'video thuyết minh':'thuyết minh').'.');
                }
                if (isset($fields['remove_team_image']) && empty($fields['team_image_token'])) {
                    $this->invalid('team_image_token', 'Vui lòng tải ảnh mới để thay ảnh đội thi.');
                }

                $directory = "competitions/{$competition->id}/projects/{$project}";
                $store = function (string $token, string $kind, string $field) use ($sessionKey, $directory, &$newPaths, &$temporaryPaths) {
                    $upload = TemporaryUpload::where('token', $token)->where('session_key', $sessionKey)
                        ->where('kind', $kind)->whereNull('consumed_at')->lockForUpdate()->first();
                    $local = Storage::disk('local');
                    if (!$upload || !$local->exists($upload->path)) $this->invalid($field, 'Vui lòng tải lại tệp đã chọn.');
                    if (in_array($kind,['registration_letter','explanation','video','evidence'],true)) SubmissionFiles::validateTemporary($upload,$kind);
                    $file = new File($local->path($upload->path));
                    $mime = $file->getMimeType();
                    if ($kind === 'team_image' && !in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp', 'image/avif', 'image/heic', 'image/heif', 'image/tiff', 'image/x-icon'], true)) {
                        $this->invalid($field, 'Vui lòng chọn tệp hình ảnh hợp lệ.');
                    }
                    $extension = $file->guessExtension();
                    $safeExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'avif', 'heic', 'heif', 'tif', 'tiff', 'ico', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip', 'mp4', 'webm', 'mov', 'avi', 'mkv', 'mp3', 'wav'];
                    $path = $directory.'/'.Str::uuid().'.'.(in_array($extension, $safeExtensions, true) ? $extension : 'bin');
                    $newPaths[] = $path;
                    $stream = $local->readStream($upload->path);
                    abort_unless(is_resource($stream), 500);
                    try {
                        abort_unless(Storage::disk('public')->writeStream($path, $stream), 500);
                    } finally {
                        if (is_resource($stream)) fclose($stream);
                    }
                    $upload->update(['consumed_at' => now()]);
                    $temporaryPaths[] = $upload->path;

                    return ['path' => $path, 'name' => $upload->original_name, 'mime_type' => $mime, 'size' => $upload->size];
                };

                if (!empty($fields['team_image_token'])) {
                    if (!empty($data['team_image'])) $removedPaths[] = ['public', $data['team_image']];
                    $data['team_image'] = $store($fields['team_image_token'], 'team_image', 'team_image_token')['path'];
                }

                foreach ($removed as $doc) $removedPaths[] = [$doc->disk, $doc->path];
                (clone $documents)->whereIn('id', $removed->pluck('id'))->delete();
                $inserts = [];
                foreach (['explanation','video','evidence'] as $kind) {
                    $tokens=$kind==='evidence'?($fields['evidence_tokens']??[]):array_filter([$fields[$kind.'_token']??null]);
                    foreach($tokens as $token){
                        $file=$store($token,$kind,$kind.'_token');
                        $file['name']=Str::limit(SubmissionFiles::prefix($kind).$file['name'],255,'');
                        $inserts[]=$file;
                    }
                }
                if (!empty($fields['registration_letter_token'])) {
                    $letter = $store($fields['registration_letter_token'], 'registration_letter', 'registration_letter_token');
                    $letter['name'] = Str::limit(RegistrationLetterController::NAME_PREFIX.$letter['name'], 255, '');
                    $inserts[] = $letter;
                }
                foreach ($inserts as $file) {
                    DB::table($this->tables->table($competition, 'documents'))->insert($file + [
                        'project_id' => $project, 'disk' => 'public', 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                if (isset($fields['leader'])) {
                    $data['leader'] = array_replace($data['leader'] ?? [], $fields['leader']);
                }
                $this->saveMembers($competition, $project, $fields);
                abort_unless($competition->fresh()?->acceptsProjectEdits(), 403);
                $updateProject($data);
            });
        } catch (\Throwable $error) {
            Storage::disk('public')->delete($newPaths);
            throw $error;
        }

        Storage::disk('local')->delete($temporaryPaths);
        foreach ($removedPaths as [$disk, $path]) \App\Support\ProjectAttachment::delete($disk, $path);
    }

    private function saveMembers(Competition $competition, int $project, array $fields): void
    {
        $table = $this->tables->table($competition, 'members');
        $query = DB::table($table)->where('project_id', $project);
        if (isset($fields['leader']) && filled($fields['leader']['name']??null)) {
            $leader = $fields['leader'];
            $values = [
                'name' => $leader['name'], 'email' => $leader['email']??null, 'phone' => $leader['phone']??null,
                'data' => json_encode(['school' => $leader['school']??null, 'class' => $leader['class']??null], JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ];
            $leaderQuery = (clone $query)->where('role', 'leader');
            if ($leaderQuery->exists()) $leaderQuery->update($values);
            else DB::table($table)->insert($values + ['project_id' => $project, 'role' => 'leader', 'created_at' => now()]);
        } elseif (isset($fields['leader'])) (clone $query)->where('role','leader')->delete();
        if (!isset($fields['edit_members'])) return;

        (clone $query)->where('role', 'member')->delete();
        foreach ($fields['members'] ?? [] as $member) {
            DB::table($table)->insert([
                'project_id' => $project, 'role' => 'member', 'name' => $member['name'],
                'email' => $member['email'] ?? null, 'phone' => $member['phone'] ?? null,
                'data' => json_encode(['class' => $member['class'] ?? null], JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
