<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Services\CompetitionTableManager;
use App\Support\ProjectAttachment;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistrationLetterController extends Controller
{
    public const NAME_PREFIX = 'Công văn đăng ký dự thi - ';

    public function showForSubmitter(Request $request, Competition $competition, int $project, CompetitionTableManager $tables)
    {
        abort_unless($this->project($competition, $project, $tables)
            ->where('submitted_by', auth('submitter')->id())
            ->where('status', '!=', 'hidden')
            ->exists(), 404);

        $letter = $this->letters($tables->table($competition, 'documents'), $project)->latest('id')->first();
        abort_unless($letter, 404);
        if ($letter->disk === 'external') return redirect()->away($letter->path);

        $disk = Storage::disk($letter->disk);
        abort_unless($disk->exists($letter->path), 404);

        $name = Str::after($letter->name, self::NAME_PREFIX);
        if (!$request->boolean('download') && self::isPdf($letter)) {
            return $disk->response($letter->path, $name, ['Content-Type' => 'application/pdf']);
        }

        return $disk->download($letter->path, $name);
    }

    public static function isPdf(object $letter): bool
    {
        return $letter->mime_type === 'application/pdf'
            || strtolower(pathinfo($letter->path, PATHINFO_EXTENSION)) === 'pdf';
    }

    public function updateForAdmin(Request $request, Competition $competition, int $project, CompetitionTableManager $tables)
    {
        return $this->replace($request, $this->project($competition, $project, $tables), $tables->table($competition, 'documents'), $competition, $project);
    }

    public function updateForSubmitter(Request $request, Competition $competition, int $project, CompetitionTableManager $tables)
    {
        $query = $this->project($competition, $project, $tables)
            ->where('submitted_by', auth('submitter')->id())
            ->where('status', '!=', 'hidden');

        abort_unless($query->exists(), 404);
        abort_unless($competition->acceptsProjectEdits(), 403);
        abort_if((clone $query)->where('status', 'reviewed')->exists(), 403, SubmitterPortalController::REVIEWED_LOCKED);

        return $this->replace($request, $query->where('status', '!=', 'reviewed'), $tables->table($competition, 'documents'), $competition, $project, true);
    }

    public function destroy(Competition $competition, int $project, CompetitionTableManager $tables)
    {
        $removed = DB::transaction(function () use ($competition, $project, $tables) {
            abort_unless($this->project($competition, $project, $tables)->lockForUpdate()->first(), 404);
            $letters = $this->letters($tables->table($competition, 'documents'), $project);
            $removed = $letters->get();
            $letters->delete();

            return $removed;
        });

        foreach ($removed as $letter) {
            ProjectAttachment::delete($letter->disk, $letter->path);
        }

        return back()->with('success', 'Đã xóa công văn đăng ký dự thi.');
    }

    private function replace(Request $request, Builder $projectQuery, string $documents, Competition $competition, int $project, bool $enforceDeadline = false)
    {
        abort_unless($projectQuery->first(), 404);
        $request->validate(['registration_letter' => 'required|file|mimes:pdf|extensions:pdf|max:51200']);
        $file = $request->file('registration_letter');
        \App\Support\SubmissionFiles::validateUploaded($file,'registration_letter');
        $extension = strtolower($file->getClientOriginalExtension());

        if ($file->guessExtension() !== $extension) {
            throw ValidationException::withMessages(['registration_letter' => 'Công văn phải là PDF hợp lệ.']);
        }

        $path = $file->storeAs("competitions/{$competition->id}/projects/{$project}/registration-letter", Str::uuid().'.'.$extension, 'public');
        abort_if(!$path, 500, 'Không thể lưu công văn đăng ký dự thi.');

        try {
            $removed = DB::transaction(function () use ($projectQuery, $documents, $project, $file, $path, $competition, $enforceDeadline) {
                abort_unless($projectQuery->lockForUpdate()->first(), 404);
                abort_if($enforceDeadline && !$competition->fresh()?->acceptsProjectEdits(), 403);
                $letters = $this->letters($documents, $project);
                $removed = $letters->get();
                $letters->delete();
                DB::table($documents)->insert([
                    'project_id' => $project,
                    'name' => Str::limit(self::NAME_PREFIX.$file->getClientOriginalName(), 255, ''),
                    'path' => $path,
                    'disk' => 'public',
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return $removed;
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        foreach ($removed as $letter) {
            ProjectAttachment::delete($letter->disk, $letter->path);
        }

        return back()->with('success', 'Đã cập nhật công văn đăng ký dự thi.');
    }

    private function project(Competition $competition, int $project, CompetitionTableManager $tables): Builder
    {
        return DB::table($tables->table($competition, 'projects'))->where('id', $project);
    }

    private function letters(string $documents, int $project): Builder
    {
        return DB::table($documents)->where('project_id', $project)->where('name', 'like', self::NAME_PREFIX.'%');
    }
}
