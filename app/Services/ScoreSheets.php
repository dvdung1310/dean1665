<?php

namespace App\Services;

use App\Models\{Competition, ScoreSheet, User};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Phiếu chấm: giám khảo lưu nháp, nộp phiếu (khóa); giám khảo hoặc Ban Tổ chức mở lại phải ghi lý do.
 * Điểm chính thức chỉ ghi vào bảng competition_{id}_scores khi nộp, nên bản nháp không ảnh hưởng điểm tổng hợp.
 */
class ScoreSheets
{
    public const LOCKED = 'Phiếu chấm đã nộp và khóa. Hãy mở lại phiếu (ghi lý do) trước khi sửa.';

    public function __construct(private CompetitionTableManager $tables) {}

    /** Phiếu hiện có; điểm đã nộp trước khi có phiếu được coi là phiếu đã nộp. */
    public function sheet(Competition $competition, int $project, int $round, int $judge): ?ScoreSheet
    {
        $sheet = ScoreSheet::where(['competition_id' => $competition->id, 'project_id' => $project, 'round_id' => $round, 'judge_id' => $judge])->first();
        if ($sheet) return $sheet;
        $score = DB::table($this->tables->table($competition, 'scores'))->where(['project_id' => $project, 'round_id' => $round, 'judge_id' => $judge])->first();
        if (!$score) return null;

        return ScoreSheet::create([
            'competition_id' => $competition->id, 'project_id' => $project, 'round_id' => $round, 'judge_id' => $judge,
            'status' => 'submitted', 'criteria_scores' => json_decode($score->criteria_scores ?: '[]', true) ?: [],
            'comments' => $score->comments, 'saved_at' => $score->updated_at, 'submitted_at' => $score->submitted_at ?? $score->updated_at,
        ]);
    }

    /** @return Collection<int, ScoreSheet> theo judge_id */
    public function forProject(Competition $competition, int $project, int $round, iterable $judgeIds): Collection
    {
        return collect($judgeIds)->mapWithKeys(fn ($judge) => [(int) $judge => $this->sheet($competition, $project, $round, (int) $judge)])->filter();
    }

    /**
     * @param  Collection  $criteria  tiêu chí của vòng cho đối tượng của dự án, keyBy id
     */
    public function save(Competition $competition, object $project, object $round, int $judge, Collection $criteria, array $input, bool $submit, User $user): ScoreSheet
    {
        $sheet = $this->sheet($competition, (int) $project->id, (int) $round->id, $judge);
        if ($sheet?->isLocked()) throw ValidationException::withMessages(['criteria_scores' => self::LOCKED]);

        $parentIds = $criteria->pluck('parent_id')->filter()->unique();
        $leaves = $criteria->reject(fn ($criterion, $id) => $parentIds->contains($id));
        $values = [];
        foreach ($leaves as $id => $criterion) {
            $value = $input['criteria_scores'][$id] ?? null;
            if (!$submit && blank($value)) continue;
            validator(['score' => $value], ['score' => [$submit ? 'required' : 'nullable', 'numeric', 'min:0', 'max:'.(float) $criterion['max_score']]], [
                'score.required' => 'Vui lòng nhập đủ điểm cho các tiêu chí trước khi nộp phiếu.',
                'score.max' => 'Điểm tiêu chí không được vượt quá điểm tối đa.',
                'score.min' => 'Điểm tiêu chí không được âm.',
            ])->validate();
            $values[$id] = (float) $value;
        }
        $total = $this->total($criteria, $values);

        return DB::transaction(function () use ($competition, $project, $round, $judge, $values, $total, $input, $submit, $user, $sheet) {
            $sheet ??= new ScoreSheet(['competition_id' => $competition->id, 'project_id' => $project->id, 'round_id' => $round->id, 'judge_id' => $judge]);
            $sheet->fill([
                'status' => $submit ? 'submitted' : 'draft',
                'criteria_scores' => $values,
                'comments' => $input['comments'] ?? null,
                'saved_at' => now(),
                'submitted_at' => $submit ? now() : $sheet->submitted_at,
            ])->save();
            if ($submit) {
                DB::table($this->tables->table($competition, 'scores'))->updateOrInsert(
                    ['project_id' => $project->id, 'round_id' => $round->id, 'judge_id' => $judge],
                    ['criteria_scores' => json_encode($values), 'total_score' => $total, 'comments' => $input['comments'] ?? null, 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now()]
                );
            }
            $sheet->events()->create(['action' => $submit ? 'submitted' : 'draft_saved', 'total_score' => $total, 'user_id' => $user->id]);

            return $sheet;
        });
    }

    /** Mở lại phiếu đã nộp (giám khảo tự mở hoặc Ban Tổ chức): bắt buộc lý do, ghi nhật ký. Điểm đã nộp được giữ tới khi giám khảo nộp lại. */
    public function reopen(Competition $competition, int $project, int $round, int $judge, string $reason, User $user): ScoreSheet
    {
        $sheet = $this->sheet($competition, $project, $round, $judge);
        abort_unless($sheet, 404);
        if (!$sheet->isLocked()) throw ValidationException::withMessages(['reason' => 'Phiếu chưa nộp nên không cần mở lại.']);

        return DB::transaction(function () use ($sheet, $reason, $user) {
            $sheet->update(['status' => 'draft']);
            $sheet->events()->create(['action' => 'reopened', 'reason' => $reason, 'user_id' => $user->id]);
            return $sheet;
        });
    }

    /** Ghi nhật ký khi Ban Tổ chức sửa điểm trực tiếp. */
    public function adminUpdated(Competition $competition, int $project, int $round, int $judge, array $values, ?string $comments, float $total, User $user): void
    {
        $sheet = ScoreSheet::firstOrNew(['competition_id' => $competition->id, 'project_id' => $project, 'round_id' => $round, 'judge_id' => $judge]);
        $sheet->fill(['status' => 'submitted', 'criteria_scores' => $values, 'comments' => $comments, 'saved_at' => now(), 'submitted_at' => $sheet->submitted_at ?? now()])->save();
        $sheet->events()->create(['action' => 'admin_updated', 'total_score' => $total, 'user_id' => $user->id]);
    }

    public function total(Collection $criteria, array $values): float
    {
        $calculate = function (string $id) use (&$calculate, $criteria, &$values) {
            if (array_key_exists($id, $values)) return $values[$id];
            return $values[$id] = $criteria->filter(fn ($criterion) => ($criterion['parent_id'] ?? null) === $id)->sum(fn ($child) => $calculate($child['id']));
        };
        return (float) $criteria->filter(fn ($criterion) => blank($criterion['parent_id'] ?? null))->sum(fn ($criterion) => $calculate($criterion['id']));
    }
}
