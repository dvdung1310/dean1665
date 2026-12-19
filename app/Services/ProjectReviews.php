<?php

namespace App\Services;

use App\Mail\ProjectReviewNotification;
use App\Models\{Competition, ProjectReview, ProjectReviewEvent, Submitter, User};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\{DB, Log, Mail, Schema};
use Illuminate\Validation\ValidationException;

/**
 * Thẩm định hồ sơ: Hợp lệ / Yêu cầu bổ sung / Không hợp lệ. Chỉ hồ sơ Hợp lệ được đưa vào chấm.
 * Chuyển lĩnh vực luôn lưu lĩnh vực ban đầu và lý do. Thông báo cho đơn vị theo cấu hình của cuộc thi.
 */
class ProjectReviews
{
    /** Chỉ gửi email khi yêu cầu bổ sung, không hợp lệ hoặc chuyển lĩnh vực; kết quả "Hợp lệ" không gửi. */
    public const DEFAULT_NOTIFY = ['supplement' => true, 'invalid' => true, 'category' => true];
    public const NOTIFY_LABELS = ['supplement' => 'Yêu cầu bổ sung', 'invalid' => 'Hồ sơ không hợp lệ', 'category' => 'Chuyển lĩnh vực'];

    public function __construct(private CompetitionTableManager $tables) {}

    public static function for(Competition $competition, int $projectId): ?ProjectReview
    {
        return ProjectReview::where('competition_id', $competition->id)->where('project_id', $projectId)->first();
    }

    /** @return Collection<int, int> id các dự án Hợp lệ (được đưa vào chấm). */
    public static function validIds(Competition $competition): Collection
    {
        return ProjectReview::where('competition_id', $competition->id)->where('decision', 'valid')->pluck('project_id')->map(fn ($id) => (int) $id);
    }

    /** Đơn vị được sửa hồ sơ: trong thời gian nhận bài khi chưa vào thẩm định, hoặc trong hạn bổ sung khi được yêu cầu bổ sung. */
    public static function canEdit(?Competition $competition, object $project): bool
    {
        if (!$competition) return false;
        $review = self::for($competition, (int) $project->id);
        if ($review?->decision === 'supplement') return $review->supplementOpen();
        if ($project->status === 'reviewed' || $review?->decision) return false;

        return $competition->acceptsProjectEdits();
    }

    public function decide(Competition $competition, int $projectId, array $input, User $user): ProjectReview
    {
        $projects = $this->tables->table($competition, 'projects');
        [$review, $events, $project] = DB::transaction(function () use ($competition, $projectId, $input, $user, $projects) {
            $project = DB::table($projects)->where('id', $projectId)->lockForUpdate()->first();
            // Chỉ thẩm định dự án đã được chuyển sang trạng thái "Thẩm định".
            abort_unless($project && $project->status === 'reviewed', 404);
            $review = ProjectReview::firstOrCreate(['competition_id' => $competition->id, 'project_id' => $projectId]);
            $events = [];

            $changes = [];
            $categoryId = (int) ($input['category_id'] ?? $project->category_id);
            if ($categoryId && $categoryId !== (int) $project->category_id) {
                $changes['Lĩnh vực'] = [(string) $competition->categories()->whereKey($project->category_id)->value('name'), (string) $competition->categories()->whereKey($categoryId)->value('name')];
                $changes['Lý do chuyển lĩnh vực'] = ['', trim((string) ($input['category_reason'] ?? ''))];
                $events[] = $this->moveCategory($competition, $review, $project, $categoryId, (string) ($input['category_reason'] ?? ''), $user);
            }

            $decision = $input['decision'] ?? null;
            $deadline = $decision === 'supplement' ? ($input['supplement_deadline'] ?? null) : null;
            $reason = trim((string) ($input['reason'] ?? '')) ?: null;
            $changed = $decision !== $review->decision || $reason !== $review->reason
                || optional($review->supplement_deadline)->format('Y-m-d H:i') !== ($deadline ? \Carbon\Carbon::parse($deadline)->format('Y-m-d H:i') : null);
            if ($decision && $changed) {
                $previous = $review->decision;
                $changes = ['Kết quả thẩm định' => [ProjectReview::DECISIONS[$previous] ?? 'Chưa thẩm định', ProjectReview::DECISIONS[$decision] ?? $decision]] + $changes;
                if ($deadline) $changes['Hạn bổ sung'] = [optional($review->supplement_deadline)->format('d/m/Y H:i') ?? '', \Carbon\Carbon::parse($deadline)->format('d/m/Y H:i')];
                $review->fill([
                    'decision' => $decision, 'reason' => $reason, 'supplement_deadline' => $deadline,
                    'supplemented_at' => $decision === 'supplement' && $review->decision !== 'supplement' ? null : $review->supplemented_at,
                    'reviewed_by' => $user->id, 'reviewed_at' => now(),
                ])->save();
                $events[] = $review->events()->create(['action' => 'decision', 'decision' => $decision, 'reason' => $reason,
                    'supplement_deadline' => $deadline, 'user_id' => $user->id]);
            }

            if ($changes) {
                $summary = isset($changes['Kết quả thẩm định']) ? 'Thẩm định: '.$changes['Kết quả thẩm định'][1] : 'Chuyển lĩnh vực khi thẩm định';
                app(ProjectActivityLog::class)->record($competition, $projectId, 'review', $summary, $changes, isset($changes['Kết quả thẩm định']) ? $reason : null);
            }

            return [$review->refresh(), $events, DB::table($projects)->where('id', $projectId)->first()];
        });

        if (empty($input['skip_notify'])) {
            foreach ($events as $event) $this->notify($competition, $project, $event);
        }

        return $review;
    }

    /** Chuyển lĩnh vực ngoài màn hình thẩm định (sửa dự án): vẫn lưu lĩnh vực ban đầu, lý do và thông báo. */
    public function changeCategory(Competition $competition, object $project, int $categoryId, string $reason, User $user, bool $notify = true): ProjectReviewEvent
    {
        $review = ProjectReview::firstOrCreate(['competition_id' => $competition->id, 'project_id' => (int) $project->id]);
        $event = $this->moveCategory($competition, $review, $project, $categoryId, $reason, $user);
        if ($notify) DB::afterCommit(fn () => $this->notify($competition, DB::table($this->tables->table($competition, 'projects'))->where('id', $project->id)->first(), $event));

        return $event;
    }

    public function markSupplemented(Competition $competition, int $projectId): void
    {
        $review = self::for($competition, $projectId);
        if ($review?->decision !== 'supplement') return;
        $review->update(['supplemented_at' => now()]);
        $review->events()->create(['action' => 'supplemented', 'reason' => 'Đơn vị đã cập nhật hồ sơ theo yêu cầu bổ sung.']);
    }

    private function moveCategory(Competition $competition, ProjectReview $review, object $project, int $categoryId, string $reason, User $user): ProjectReviewEvent
    {
        $reason = trim($reason);
        if ($reason === '') throw ValidationException::withMessages(['category_reason' => 'Vui lòng ghi lý do chuyển lĩnh vực.']);
        $categories = $competition->categories()->pluck('name', 'id');
        if (!$categories->has($categoryId)) throw ValidationException::withMessages(['category_id' => 'Lĩnh vực không thuộc cuộc thi này.']);
        $fromId = $project->category_id ? (int) $project->category_id : null;
        if ($review->original_category_id === null) {
            $review->forceFill(['original_category_id' => $fromId ?? 0, 'original_category_name' => $fromId ? ($categories[$fromId] ?? null) : null])->save();
        }
        DB::table($this->tables->table($competition, 'projects'))->where('id', $project->id)->update(['category_id' => $categoryId, 'updated_at' => now()]);

        return $review->events()->create([
            'action' => 'category', 'reason' => $reason, 'user_id' => $user->id,
            'from_category_id' => $fromId, 'from_category_name' => $fromId ? ($categories[$fromId] ?? null) : null,
            'to_category_id' => $categoryId, 'to_category_name' => $categories[$categoryId],
        ]);
    }

    public function notify(Competition $competition, ?object $project, ProjectReviewEvent $event): void
    {
        $type = $event->action === 'category' ? 'category' : $event->decision;
        if (!$project || !isset(self::DEFAULT_NOTIFY[$type ?? '']) || !$competition->reviewNotifies($type)) return;
        $data = json_decode($project->data ?: '{}', true) ?: [];
        $email = ($project->submitted_by ? Submitter::find($project->submitted_by)?->email : null) ?: ($data['officer']['email'] ?? null);
        if (!$email) {
            $event->update(['notify_error' => 'Không có email của cán bộ nộp bài.']);
            return;
        }
        try {
            $mail = Mail::to($email);
            if ($copies = $competition->reviewCopyEmails()) $mail->cc($copies);
            $mail->send(new ProjectReviewNotification($competition, $project, $event));
            $event->update(['notified_to' => $email, 'notified_at' => now(), 'notify_error' => null]);
        } catch (\Throwable $exception) {
            Log::warning('Không gửi được thông báo thẩm định', ['project' => $project->id, 'error' => $exception->getMessage()]);
            $event->update(['notified_to' => $email, 'notify_error' => mb_substr($exception->getMessage(), 0, 500)]);
        }
    }
}
