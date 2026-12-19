<?php

namespace App\Services;

use App\Http\Controllers\JudgePortalController;
use App\Models\{Competition, CompetitionInstitution, CompetitionResult, ScoreSheet, User};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\{DB, Schema};

/**
 * Dữ liệu điểm đã nộp theo dự án của một vòng, dùng chung cho xét chọn và các báo cáo.
 * Điểm tổng hợp = trung bình cộng các phiếu đã nộp; thứ hạng tính trong từng khối vì mỗi khối có bộ tiêu chí riêng.
 */
class CompetitionScores
{
    public function __construct(private CompetitionTableManager $tables) {}

    /** Dự án Hợp lệ kèm thông tin hiển thị, khóa theo id. */
    public function projects(Competition $competition): Collection
    {
        $categories = $competition->categories()->pluck('name', 'id');
        $audiences = $competition->audiences()->pluck('name', 'id');

        return DB::table($this->tables->table($competition, 'projects'))->whereIn('status', ['submitted', 'reviewed'])
            ->whereIntegerInRaw('id', ProjectReviews::validIds($competition))->orderBy('code')->get()
            ->map(function ($project) use ($categories, $audiences) {
                $data = json_decode($project->data ?: '{}', true) ?: [];

                return (object) [
                    'id' => (int) $project->id, 'code' => $project->code, 'title' => $project->title,
                    'audience_id' => (int) $project->audience_id, 'category_id' => (int) $project->category_id, 'round_id' => (int) $project->current_round_id,
                    'audience' => $audiences[$project->audience_id] ?? '', 'category' => $categories[$project->category_id] ?? '',
                    'institution' => $data['institution']['name'] ?? ($data['leader']['school'] ?? ''),
                    'sender' => ($data['province']['name'] ?? null) ?: ($data['officer']['unit'] ?? ''),
                    'data' => $data,
                ];
            })->keyBy('id');
    }

    public function round(Competition $competition, string $stage): ?object
    {
        $round = DB::table($this->tables->table($competition, 'rounds'))->where('name', JudgePortalController::STAGES[$stage]['round'])->first();
        if ($round) $round->criteria = json_decode($round->criteria ?: '[]', true) ?: [];

        return $round;
    }

    /**
     * Thêm vào mỗi dự án: judges (điểm, trạng thái phiếu), average, gap, rank, lock. Vòng chung kết chỉ gồm dự án đã vào vòng
     * hoặc đã được phân công chấm vòng này.
     */
    public function stage(Competition $competition, string $stage): Collection
    {
        $projects = $this->projects($competition);
        $round = $this->round($competition, $stage);
        $pivot = $this->tables->table($competition, JudgePortalController::STAGES[$stage]['table']);
        $assigned = Schema::hasTable($pivot) ? DB::table($pivot)->get(['project_id', 'judge_id'])->groupBy('project_id') : collect();
        $scores = $round ? DB::table($this->tables->table($competition, 'scores'))->where('round_id', $round->id)->whereNotNull('total_score')->get()->groupBy('project_id') : collect();
        $sheets = $round ? ScoreSheet::where(['competition_id' => $competition->id, 'round_id' => $round->id])->get()->keyBy(fn ($sheet) => $sheet->project_id.'-'.$sheet->judge_id) : collect();
        $judges = $this->judges($competition);

        if ($stage === 'chung-ket') {
            $projects = $projects->filter(fn ($project) => $assigned->has($project->id) || ($round && $project->round_id === (int) $round->id));
        }
        foreach ($projects as $project) {
            $projectScores = collect($scores[$project->id] ?? [])->keyBy('judge_id');
            $ids = collect($assigned[$project->id] ?? [])->pluck('judge_id')->merge($projectScores->keys())->unique();
            $project->judges = $ids->filter(fn ($id) => $judges->has($id))->map(function ($id) use ($judges, $project, $projectScores, $sheets) {
                $score = $projectScores->get($id);
                $sheet = $sheets->get($project->id.'-'.$id);
                [$state, $locked] = match (true) {
                    $sheet?->status === 'draft' && $score !== null => ['Đã mở lại – chờ nộp lại', false],
                    $sheet?->status === 'draft' => ['Đang chấm (bản nháp)', false],
                    $score !== null => ['Đã nộp · khóa', true],
                    default => ['Chưa chấm', false],
                };

                return (object) [
                    'id' => (int) $id, 'name' => $judges[$id]->name, 'unit' => $judges[$id]->unit, 'state' => $state, 'locked' => $locked,
                    'total' => $score ? (float) $score->total_score : null,
                    'criteria_scores' => $score ? (json_decode($score->criteria_scores ?: '[]', true) ?: []) : [],
                    'comments' => $score?->comments, 'submitted_at' => $score ? ($score->submitted_at ?? $score->updated_at) : null,
                ];
            })->sortBy(fn ($judge) => CompetitionInstitution::sortKey($judge->name), SORT_STRING)->values();
            $totals = $project->judges->pluck('total')->filter(fn ($total) => $total !== null);
            $done = $project->judges->where('locked', true)->count();
            $project->average = $totals->isEmpty() ? null : round($totals->avg(), 2);
            $project->gap = $totals->count() > 1 ? round($totals->max() - $totals->min(), 2) : null;
            $project->locked = $project->judges->isNotEmpty() && $done === $project->judges->count();
            $project->lock = match (true) {
                $project->judges->isEmpty() => 'Chưa phân công',
                $project->locked => 'Đã khóa '.$done.'/'.$done.' phiếu',
                default => 'Chưa khóa – đã nộp '.$done.'/'.$project->judges->count().' phiếu',
            };
            $project->rank = null;
        }
        foreach ($projects->filter(fn ($project) => $project->average !== null)->groupBy('audience_id') as $group) {
            foreach ($group as $project) $project->rank = $group->filter(fn ($other) => $other->average > $project->average)->count() + 1;
        }

        return $projects;
    }

    /**
     * Danh sách dự kiến vào Chung kết từ điểm Vòng bán kết ĐÃ CHỐT (mọi phiếu của dự án đã nộp, khóa).
     * Trong mỗi khối: lĩnh vực có cấu hình suất lấy đủ số suất theo điểm; phần suất còn lại của khối dành cho
     * các lĩnh vực không cấu hình, xét theo điểm; tổng không vượt số suất của khối (mặc định GDĐH 50, GDNN 40, THPT 30, THCS 30).
     *
     * Mỗi dự án được chọn có thêm: preview_rank (thứ tự trong khối), category_rank (hạng trong khối + lĩnh vực),
     * boundary_tie (đồng điểm với dự án ngoài danh sách cùng khối — cần Ban Tổ chức xem xét).
     *
     * @return array{projects: Collection, summary: array<int, array>}
     */
    public function finalPreview(Competition $competition, ?Collection $projects = null): array
    {
        $projects ??= $this->stage($competition, 'ban-ket');
        $byScore = fn (Collection $items) => $items->sort(fn ($a, $b) => [$b->average, $a->code] <=> [$a->average, $b->code])->values();
        $locked = $projects->filter(fn ($project) => $project->locked && $project->average !== null);
        $categories = $competition->categories()->pluck('name', 'id');
        $selected = collect();
        $summary = [];

        foreach ($competition->audiences as $audience) {
            $pool = $byScore($locked->where('audience_id', $audience->id));
            foreach ($pool->groupBy('category_id') as $group) {
                foreach ($group as $project) $project->category_rank = $group->filter(fn ($other) => $other->average > $project->average)->count() + 1;
            }
            $cap = $competition->finalSlots($audience->id);
            $categorySlots = $competition->categorySlots($audience->id);

            $picked = collect();
            foreach ($categorySlots as $categoryId => $slots) {
                $picked = $picked->merge($pool->where('category_id', $categoryId)->take($slots));
            }
            $open = $pool->reject(fn ($project) => array_key_exists($project->category_id, $categorySlots));
            $picked = $picked->merge($cap === null ? $open : $open->take(max(0, $cap - $picked->count())));
            $picked = $byScore($picked);
            if ($cap !== null) $picked = $picked->take($cap)->values();

            $pickedIds = $picked->pluck('id')->flip();
            $outsideScores = $pool->reject(fn ($project) => $pickedIds->has($project->id))->pluck('average')->map(fn ($value) => (string) $value)->flip();
            foreach ($picked as $index => $project) {
                $project->preview_rank = $index + 1;
                $project->boundary_tie = $outsideScores->has((string) $project->average);
            }
            $selected = $selected->merge($picked);

            $summary[$audience->id] = [
                'name' => $audience->name, 'cap' => $cap, 'count' => $picked->count(),
                'locked' => $pool->count(), 'pending' => $projects->where('audience_id', $audience->id)->count() - $pool->count(),
                'categories' => $categories->map(fn ($name, $id) => [
                    'name' => $name, 'slots' => $categorySlots[$id] ?? null,
                    'count' => $picked->where('category_id', $id)->count(), 'pool' => $pool->where('category_id', $id)->count(),
                ])->all(),
            ];
        }

        return ['projects' => $selected->values(), 'summary' => $summary];
    }

    /** Sắp theo khối (thứ tự cấu hình), rồi thứ hạng; dự án chưa có điểm xếp cuối khối. */
    public function ranked(Competition $competition, Collection $projects): Collection
    {
        $order = $competition->audiences()->pluck('id')->flip();

        return $projects->sortBy(fn ($project) => sprintf('%05d|%06d|%s', $order[$project->audience_id] ?? 99999, $project->rank ?? 999999, $project->code))->values();
    }

    /** @return Collection<int, CompetitionResult> theo project_id */
    public function results(Competition $competition): Collection
    {
        return CompetitionResult::where('competition_id', $competition->id)->get()->keyBy('project_id');
    }

    /** Dự án được xét giải: đang ở Vòng chung kết, đã duyệt vào Chung kết hoặc đã có giải. */
    public function awardCandidates(Competition $competition, Collection $results): Collection
    {
        $stage = $this->stage($competition, 'chung-ket');
        $others = $this->projects($competition)
            ->filter(fn ($project) => !$stage->has($project->id) && (($results->get($project->id)?->final_status) === 'approved' || $results->get($project->id)?->award_level))
            ->each(function ($project) {
                $project->judges = collect();
                $project->average = $project->gap = $project->rank = null;
                $project->locked = false;
            });

        return $stage->union($others);
    }

    /** Giám khảo của cuộc thi kèm đơn vị công tác, theo id. */
    public function judges(Competition $competition): Collection
    {
        $judges = DB::table($this->tables->table($competition, 'judges'))->get(['id', 'name', 'email', 'user_id']);
        $units = User::whereIn('id', $judges->pluck('user_id')->filter())->pluck('work_unit', 'id');

        return $judges->each(fn ($judge) => $judge->unit = $units[$judge->user_id] ?? null)->keyBy('id');
    }

    /** Tiêu chí của một khối theo thứ tự cây: mỗi phần tử thêm depth và leaf. */
    public function criteria(?object $round, int $audienceId): array
    {
        $all = collect($round->criteria ?? [])->filter(fn ($item) => (int) ($item['audience_id'] ?? 0) === $audienceId)->sortBy(fn ($item) => (int) ($item['sort_order'] ?? 0));
        $walk = function ($parent, int $depth) use (&$walk, $all) {
            $list = [];
            foreach ($all->filter(fn ($item) => ($item['parent_id'] ?? null ?: null) === $parent) as $item) {
                $children = $walk($item['id'], $depth + 1);
                array_push($list, $item + ['depth' => $depth, 'leaf' => !$children], ...$children);
            }

            return $list;
        };

        return $walk(null, 0);
    }

    /** Điểm của một tiêu chí; tiêu chí cha là tổng các tiêu chí con. */
    public function criterionScore(array $criteria, string $id, array $scores): ?float
    {
        $children = array_filter($criteria, fn ($item) => ($item['parent_id'] ?? null) === $id);
        if (!$children) return isset($scores[$id]) ? (float) $scores[$id] : null;
        $values = array_filter(array_map(fn ($child) => $this->criterionScore($criteria, $child['id'], $scores), $children), fn ($value) => $value !== null);

        return $values ? array_sum($values) : null;
    }
}
