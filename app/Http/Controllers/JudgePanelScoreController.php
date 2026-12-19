<?php

namespace App\Http\Controllers;

use App\Models\{Competition, JudgePanel, JudgePanelMember};
use App\Services\{CompetitionTableManager, ProjectReviews};
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Support\Str;

/** Tổ trưởng, tổ phó xem điểm từng thành viên tổ trên mọi dự án thuộc lĩnh vực/đối tượng của tổ, theo vòng bán kết hoặc chung kết. */
class JudgePanelScoreController extends Controller
{
    public function show(Request $request, Competition $competition, JudgePanel $panel, CompetitionTableManager $tables)
    {
        abort_unless($panel->competition_id === $competition->id, 404);
        $judge = DB::table($tables->table($competition, 'judges'))->where('user_id', auth()->id())->where('is_active', true)->first();
        abort_unless($judge, 403);
        $panel->load('members');
        $me = $panel->members->firstWhere('judge_id', $judge->id);
        abort_unless($me && in_array($me->role, JudgePanelMember::MANAGERS, true), 403, 'Chỉ tổ trưởng, tổ phó được xem điểm của tổ.');

        $stage = $request->query('vong');
        if (!isset(JudgePortalController::STAGES[$stage])) $stage = 'ban-ket';
        $stageConfig = JudgePortalController::STAGES[$stage];
        $roundsTable = $tables->table($competition, 'rounds');
        $roundId = DB::table($roundsTable)->where('name', $stageConfig['round'])->value('id');
        $finalId = DB::table($roundsTable)->where('name', JudgePortalController::STAGES['chung-ket']['round'])->value('id');
        $assignTable = $tables->table($competition, $stageConfig['table']);
        $hasAssignTable = Schema::hasTable($assignTable);

        $memberIds = $panel->members->pluck('judge_id')->map(fn ($id) => (int) $id)->all();
        $judgeNames = DB::table($tables->table($competition, 'judges'))->whereIn('id', $memberIds ?: [0])->pluck('name', 'id');
        $members = $panel->members->filter(fn ($member) => isset($judgeNames[$member->judge_id]))->values();
        $categoryIds = $panel->categoryIds();
        $audienceIds = $panel->audienceIds();

        // Dự án của vòng: hợp lệ và đang ở vòng này (bán kết gồm cả dự án đã vào chung kết) hoặc đã được phân công chấm vòng này.
        $projectsTable = $tables->table($competition, 'projects');
        $currentRounds = array_values(array_filter($stage === 'ban-ket' ? [$roundId, $finalId] : [$roundId]));
        $projects = DB::table($projectsTable)
            ->whereIn('id', ProjectReviews::validIds($competition)->all() ?: [0])
            ->where(function ($query) use ($currentRounds, $hasAssignTable, $assignTable, $projectsTable) {
                $query->whereIn('current_round_id', $currentRounds ?: [0]);
                if ($hasAssignTable) $query->orWhereExists(fn ($exists) => $exists->selectRaw('1')->from($assignTable)->whereColumn($assignTable.'.project_id', $projectsTable.'.id'));
            })
            ->when($categoryIds, fn ($query) => $query->whereIn('category_id', $categoryIds))
            ->when($audienceIds, fn ($query) => $query->whereIn('audience_id', $audienceIds))
            ->orderBy('title')->get(['id', 'code', 'title', 'category_id', 'audience_id']);
        $projectIds = $projects->pluck('id')->all() ?: [0];

        $scores = $roundId ? DB::table($tables->table($competition, 'scores'))
            ->whereIn('project_id', $projectIds)->whereIn('judge_id', $memberIds ?: [0])->where('round_id', $roundId)
            ->get(['project_id', 'judge_id', 'total_score'])->groupBy('project_id')
            ->map(fn ($rows) => $rows->mapWithKeys(fn ($row) => [(int) $row->judge_id => (float) $row->total_score])) : collect();
        $assignments = $hasAssignTable ? DB::table($assignTable)->whereIn('project_id', $projectIds)->whereIn('judge_id', $memberIds ?: [0])
            ->get()->groupBy('project_id')->map(fn ($rows) => $rows->pluck('judge_id')->map(fn ($id) => (int) $id)->all()) : collect();
        $drafts = $roundId ? \App\Models\ScoreSheet::where(['competition_id' => $competition->id, 'round_id' => $roundId, 'status' => 'draft'])
            ->whereIn('project_id', $projectIds)->whereIn('judge_id', $memberIds ?: [0])->get(['project_id', 'judge_id'])
            ->groupBy('project_id')->map(fn ($rows) => $rows->pluck('judge_id')->map(fn ($id) => (int) $id)->all()) : collect();

        // Tổng hợp theo thành viên: số dự án được giao, đã nộp, điểm trung bình đã chấm.
        $summary = $members->mapWithKeys(function ($member) use ($projects, $assignments, $scores) {
            $id = (int) $member->judge_id;
            $assigned = $projects->filter(fn ($project) => in_array($id, $assignments[$project->id] ?? [], true))->count();
            $given = $projects->map(fn ($project) => ($scores[$project->id] ?? collect())->get($id))->filter(fn ($score) => $score !== null);
            return [$id => ['assigned' => $assigned, 'scored' => $given->count(), 'average' => $given->isNotEmpty() ? $given->avg() : null]];
        });
        $categories = $competition->categories()->pluck('name', 'id');
        $audiences = $competition->audiences()->pluck('name', 'id');

        return view('judge.panel', compact('competition', 'panel', 'me', 'members', 'judgeNames', 'projects', 'scores', 'assignments', 'drafts', 'summary', 'categories', 'audiences', 'stage', 'stageConfig'));
    }

    /** Các tổ mà người đang đăng nhập là tổ trưởng/tổ phó, trong các cuộc thi cho trước. */
    public static function managedPanels(Collection $competitions, CompetitionTableManager $tables): Collection
    {
        $panels = collect();
        foreach ($competitions as $competition) {
            $judgesTable = $tables->table($competition, 'judges');
            if (!Schema::hasTable($judgesTable)) continue;
            $judgeId = DB::table($judgesTable)->where('user_id', auth()->id())->where('is_active', true)->value('id');
            if (!$judgeId) continue;
            $competition->judgePanels()->whereHas('members', fn ($query) => $query->where('judge_id', $judgeId)->whereIn('role', JudgePanelMember::MANAGERS))
                ->with(['members' => fn ($query) => $query->where('judge_id', $judgeId)])->get()
                ->each(function ($panel) use ($competition, $panels) {
                    $panel->setRelation('competition', $competition);
                    $panels->push($panel);
                });
        }
        return $panels;
    }
}
