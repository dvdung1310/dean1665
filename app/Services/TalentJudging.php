<?php

namespace App\Services;

use App\Models\{Competition, CompetitionResult, JudgePanel, TalentCandidate, TalentMemberScore, TalentProjectPick};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;

/**
 * Vòng chung kết: giám khảo được phân công chọn dự án vào Talent Pool, rồi chấm cá nhân thành viên các dự án mình đã chọn.
 *
 * Chấm cá nhân thành viên nhóm ở Vòng chung kết (theo 05 tiêu chí Talent Pool) và xét điều kiện đề xuất:
 * - Điểm cá nhân = trung bình điểm của các giám khảo trong BGK đã chấm (có mặt), đạt từ 80% tổng điểm tối đa (80/100);
 * - Ít nhất 2/3 giám khảo có mặt đồng ý;
 * - Tối đa 02 cá nhân mỗi BGK (Tổ chấm), lấy theo điểm cá nhân từ cao xuống; không bắt buộc đủ 02.
 */
class TalentJudging
{
    public const MIN_RATE = 0.8;
    public const MIN_AGREE = 2 / 3;
    public const MAX_PER_PANEL = 2;

    public function __construct(private CompetitionTableManager $tables) {}

    /** Quyết định của các giám khảo đang được phân công chấm Chung kết: [project_id => [judge_id => true (chọn) | false (không chọn)]]; chưa quyết định thì không có khóa. */
    public function choices(Competition $competition): Collection
    {
        $pivot = $this->tables->table($competition, 'final_judge');
        if (!Schema::hasTable($pivot)) return collect();

        return DB::table('talent_project_picks as picks')
            ->join($pivot.' as assigned', fn ($join) => $join->on('assigned.project_id', '=', 'picks.project_id')->on('assigned.judge_id', '=', 'picks.judge_id'))
            ->where('picks.competition_id', $competition->id)->get(['picks.project_id', 'picks.judge_id', 'picks.selected'])
            ->groupBy('project_id')->map(fn ($rows) => $rows->mapWithKeys(fn ($row) => [(int) $row->judge_id => (bool) $row->selected]));
    }

    /** Dự án có trong Talent Pool: ít nhất một giám khảo chọn, hoặc đã có điểm cá nhân (kể cả khi đổi phân công sau đó). */
    public function selectedProjectIds(Competition $competition): Collection
    {
        return $this->choices($competition)->filter(fn ($judges) => $judges->contains(true))->keys()
            ->merge(TalentMemberScore::where('competition_id', $competition->id)->distinct()->pluck('project_id'))
            ->map(fn ($id) => (int) $id)->unique()->values();
    }

    public function isSelected(Competition $competition, int $projectId): bool
    {
        return $this->selectedProjectIds($competition)->contains($projectId);
    }

    /** Quyết định của một giám khảo: true (chọn), false (không chọn), null (chưa quyết định). */
    public function choiceOf(Competition $competition, int $projectId, int $judgeId): ?bool
    {
        return TalentProjectPick::where(['competition_id' => $competition->id, 'project_id' => $projectId, 'judge_id' => $judgeId])->first()?->selected;
    }

    /** Giám khảo chọn / không chọn dự án. Đã chấm thành viên thì phải xóa điểm trước khi chuyển sang không chọn, để không mất hoặc "treo" điểm. */
    public function pick(Competition $competition, int $projectId, int $judgeId, bool $selected): void
    {
        $key = ['competition_id' => $competition->id, 'project_id' => $projectId, 'judge_id' => $judgeId];
        if (!$selected && TalentMemberScore::where($key)->exists()) {
            throw ValidationException::withMessages(['selected' => 'Bạn đã chấm điểm thành viên của dự án này. Hãy xóa hết điểm đã chấm rồi mới chuyển sang Không chọn.']);
        }
        TalentProjectPick::updateOrCreate($key, ['selected' => $selected]);
    }

    /** Phiếu của một giám khảo cho các thành viên của dự án, theo member_id. */
    public function forJudge(Competition $competition, int $projectId, int $judgeId): Collection
    {
        return TalentMemberScore::where(['competition_id' => $competition->id, 'project_id' => $projectId, 'judge_id' => $judgeId])->get()->keyBy('member_id');
    }

    /**
     * Lưu phiếu của một giám khảo. $input: [member_id => ['scores' => [i => điểm], 'agree' => bool]].
     * Thành viên không có điểm nào thì xóa phiếu (giám khảo không chấm thành viên đó).
     */
    public function save(Competition $competition, int $projectId, int $judgeId, Collection $members, array $input): void
    {
        $criteria = $competition->talentCriteria();
        DB::transaction(function () use ($competition, $projectId, $judgeId, $members, $input, $criteria) {
            foreach ($members as $member) {
                $row = $input[$member->id] ?? [];
                $scores = array_map(fn ($i) => filled($row['scores'][$i] ?? null) ? (float) $row['scores'][$i] : null, array_keys($criteria));
                $key = ['competition_id' => $competition->id, 'member_id' => $member->id, 'judge_id' => $judgeId];
                if (collect($scores)->filter(fn ($score) => $score !== null)->isEmpty()) {
                    TalentMemberScore::where($key)->delete();
                    continue;
                }
                TalentMemberScore::updateOrCreate($key, [
                    'project_id' => $projectId, 'scores' => $scores, 'total' => array_sum($scores), 'agree' => (bool) ($row['agree'] ?? false),
                ]);
            }
        });
        $this->sync($competition);
    }

    /**
     * Tổng hợp theo thành viên (khóa member_id): BGK, số giám khảo có mặt/đồng ý, điểm trung bình từng tiêu chí và tổng,
     * cùng kết quả xét từng điều kiện.
     */
    public function summary(Competition $competition): Collection
    {
        $rows = TalentMemberScore::where('competition_id', $competition->id)->get();
        if ($rows->isEmpty()) return collect();
        $criteria = $competition->talentCriteria();
        $maxTotal = array_sum(array_column($criteria, 'max'));
        $members = DB::table($this->tables->table($competition, 'members'))->whereIn('id', $rows->pluck('member_id')->unique())->get()->keyBy('id');
        $projects = DB::table($this->tables->table($competition, 'projects'))->whereIn('id', $rows->pluck('project_id')->unique())->get(['id', 'audience_id', 'category_id'])->keyBy('id');
        $panels = $competition->judgePanels()->orderBy('sort_order')->orderBy('id')->get();

        $items = $rows->groupBy('member_id')->filter(fn ($group, $memberId) => $members->has($memberId))->map(function ($group, $memberId) use ($criteria, $maxTotal, $members, $projects, $panels) {
            $project = $projects->get($group->first()->project_id);
            $panel = $project ? $this->panelFor($panels, $project) : null;
            $present = $group->count();
            $agree = $group->where('agree', true)->count();
            $average = round($group->avg('total'), 2);

            return (object) [
                'member_id' => (int) $memberId, 'project_id' => (int) $group->first()->project_id, 'name' => $members[$memberId]->name,
                'panel_id' => $panel?->id, 'panel' => $panel?->name ?? 'Chưa xếp BGK',
                'present' => $present, 'agree' => $agree, 'average' => $average, 'max_total' => $maxTotal,
                'criteria' => array_map(fn ($i) => round($group->avg(fn ($row) => (float) ($row->scores[$i] ?? 0)), 2), array_keys($criteria)),
                'meets_score' => $average >= self::MIN_RATE * $maxTotal - 0.0001,
                'meets_votes' => $agree * 3 >= $present * 2,
                'panel_rank' => null, 'within_limit' => false, 'eligible' => false,
            ];
        });

        // Mỗi BGK tối đa 02 cá nhân đạt cả hai điều kiện, ưu tiên điểm cao, rồi tỷ lệ đồng ý.
        foreach ($items->filter(fn ($item) => $item->meets_score && $item->meets_votes)->groupBy(fn ($item) => $item->panel_id ?? 'none') as $group) {
            $group->sortByDesc(fn ($item) => sprintf('%09.2f|%05.3f', $item->average, $item->agree / max(1, $item->present)))->values()
                ->each(function ($item, $i) {
                    $item->panel_rank = $i + 1;
                    $item->within_limit = $i < self::MAX_PER_PANEL;
                    $item->eligible = $item->within_limit;
                });
        }

        return $items;
    }

    /** Đưa thành viên đã được BGK chấm vào danh sách Talent Pool; điểm và biểu quyết luôn lấy theo phiếu BGK. */
    public function sync(Competition $competition): void
    {
        $summary = $this->summary($competition);
        $scored = $summary->keys()->all();
        $members = DB::table($this->tables->table($competition, 'members'))->whereIn('id', $scored ?: [0])->get()->keyBy('id');
        foreach ($summary as $item) {
            $member = $members[$item->member_id];
            $info = json_decode($member->data ?: '{}', true) ?: [];
            $candidate = TalentCandidate::where('competition_id', $competition->id)
                ->where(fn ($query) => $query->where('member_id', $item->member_id)->orWhere(fn ($same) => $same->where('project_id', $item->project_id)->where('name', $member->name)))
                ->first() ?? new TalentCandidate([
                    'competition_id' => $competition->id, 'project_id' => $item->project_id, 'name' => $member->name, 'status' => 'proposed',
                    'school' => ($info['school'] ?? null) ?: null,
                    'role' => $member->role === 'leader' ? 'Trưởng nhóm' : (($info['team_role'] ?? null) ?: 'Thành viên'),
                ]);
            $candidate->fill(['member_id' => $item->member_id, 'scores' => $item->criteria, 'votes_for' => $item->agree, 'votes_total' => $item->present])->save();
        }
        // Thành viên không còn phiếu BGK nào (giám khảo xóa hết điểm) thì bỏ khỏi danh sách nếu chưa được duyệt.
        TalentCandidate::where('competition_id', $competition->id)->whereNotNull('member_id')->whereNotIn('member_id', $scored ?: [0])
            ->where('status', '!=', 'approved')->delete();
    }

    /** BGK phụ trách dự án: tổ đầu tiên có đối tượng và lĩnh vực phù hợp (để trống nghĩa là phụ trách tất cả). */
    private function panelFor(Collection $panels, object $project): ?JudgePanel
    {
        return $panels->first(fn (JudgePanel $panel) => (!$panel->audienceIds() || in_array((int) $project->audience_id, $panel->audienceIds(), true))
            && (!$panel->categoryIds() || in_array((int) $project->category_id, $panel->categoryIds(), true)));
    }
}
