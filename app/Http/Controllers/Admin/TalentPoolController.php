<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Competition, TalentCandidate, TalentMemberScore};
use App\Services\{CompetitionScores, CompetitionTableManager, TalentJudging};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\{Rule, ValidationException};

/** Đề xuất, chấm và phê duyệt cá nhân vào Talent Pool. */
class TalentPoolController extends Controller
{
    /** Tab xem điểm cá nhân của mọi thành viên theo từng dự án Vòng chung kết. */
    public const MEMBER_SCORES = 'diem-thanh-vien';

    /** Tab xem mọi dự án vào Chung kết và giám khảo nào đã chọn vào Talent Pool (chỉ xem; giám khảo tự chọn ở cổng chấm thi). */
    public const PROJECTS = 'du-an-chung-ket';

    public function index(Request $request, Competition $competition, CompetitionScores $scores, CompetitionTableManager $tables, TalentJudging $judging)
    {
        // Thành viên được BGK chung kết chấm cá nhân luôn có mặt trong danh sách, điểm/biểu quyết lấy theo phiếu BGK.
        $judging->sync($competition);
        $judged = $judging->summary($competition);
        $tab = in_array($request->query('muc'), [self::MEMBER_SCORES, self::PROJECTS], true) ? $request->query('muc') : 'danh-sach';
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:200'], 'audience_id' => ['nullable', 'integer'], 'category_id' => ['nullable', 'integer'],
            'scored' => ['nullable', Rule::in(['yes', 'no', 'eligible'])],
        ]);
        $keyword = trim((string) ($filters['q'] ?? ''));
        $projects = $scores->projects($competition);
        $candidates = TalentCandidate::where('competition_id', $competition->id)->orderBy('name')->get()->filter(fn ($candidate) => $projects->has($candidate->project_id));
        $added = $candidates->mapWithKeys(fn ($candidate) => [$candidate->project_id.'|'.mb_strtolower($candidate->name) => true]);
        $finalists = $this->finalists($competition, $scores, $projects);
        $selected = $judging->selectedProjectIds($competition)->flip();
        if ($tab === self::PROJECTS) {
            return view('admin.competitions.talent.projects', [
                'competition' => $competition, 'tab' => $tab, 'canViewProject' => $request->user()->canOpenCompetitionSection($competition, 'projects'),
            ] + $this->finalistRows($competition, $scores, $tables, $finalists, $judging->choices($competition)));
        }
        // Chỉ xét thí sinh của dự án Chung kết đã được giám khảo chọn vào Talent Pool.
        $finalists = $finalists->filter(fn ($project) => $selected->has($project->id));
        $searching = $keyword !== '' || filled($filters['audience_id'] ?? null) || filled($filters['category_id'] ?? null);
        if ($tab === self::MEMBER_SCORES) {
            return view('admin.competitions.talent.member-scores', [
                'competition' => $competition, 'tab' => $tab, 'filters' => $filters, 'criteria' => $competition->talentCriteria(), 'judged' => $judged,
                'audiences' => $competition->audiences()->pluck('name', 'id'), 'categories' => $competition->categories()->pluck('name', 'id'),
                'finalistCount' => $finalists->count(),
            ] + $this->memberScores($competition, $tables, $finalists, $judged, $judging->choices($competition), $filters));
        }
        $found = !$searching ? collect() : $finalists
            ->when($keyword !== '', fn ($items) => $items->filter(fn ($project) => str_contains(mb_strtolower($project->code.' '.$project->title), mb_strtolower($keyword))))
            ->when(filled($filters['audience_id'] ?? null), fn ($items) => $items->where('audience_id', (int) $filters['audience_id']))
            ->when(filled($filters['category_id'] ?? null), fn ($items) => $items->where('category_id', (int) $filters['category_id']))
            ->take(50);
        $members = $found->isEmpty() ? collect() : DB::table($tables->table($competition, 'members'))->whereIn('project_id', $found->keys())->orderBy('id')->get()
            ->reject(fn ($member) => isset($added[$member->project_id.'|'.mb_strtolower($member->name)]))->groupBy('project_id');

        return view('admin.competitions.talent.index', [
            'competition' => $competition, 'projects' => $projects, 'candidates' => $candidates, 'criteria' => $competition->talentCriteria(),
            'keyword' => $keyword, 'filters' => $filters, 'searching' => $searching, 'found' => $found, 'members' => $members, 'finalistCount' => $finalists->count(),
            'audiences' => $competition->audiences()->pluck('name', 'id'), 'categories' => $competition->categories()->pluck('name', 'id'),
            'canApprove' => CompetitionResultController::canApprove($request->user(), $competition), 'judged' => $judged, 'tab' => $tab,
        ]);
    }

    public function store(Request $request, Competition $competition, CompetitionScores $scores, CompetitionTableManager $tables, TalentJudging $judging)
    {
        $data = $request->validate(['member_id' => ['required', 'integer']]);
        $member = DB::table($tables->table($competition, 'members'))->where('id', $data['member_id'])->first();
        $projects = $scores->projects($competition);
        $project = $member ? $projects->get($member->project_id) : null;
        abort_unless($project, 404);
        abort_unless($this->finalists($competition, $scores, $projects)->has($project->id), 422, 'Chỉ đề xuất thí sinh của dự án vào Chung kết.');
        abort_unless($judging->isSelected($competition, $project->id), 422, 'Chưa có giám khảo nào chọn dự án vào Talent Pool.');
        $info = json_decode($member->data ?: '{}', true) ?: [];
        TalentCandidate::firstOrCreate(['competition_id' => $competition->id, 'project_id' => $project->id, 'name' => $member->name], [
            'school' => ($info['school'] ?? null) ?: $project->institution,
            'role' => $member->role === 'leader' ? 'Trưởng nhóm' : (($info['team_role'] ?? null) ?: 'Thành viên'),
            'status' => 'proposed',
        ]);

        return redirect()->route('admin.competitions.talent.index', $competition)->with('success', 'Đã thêm '.$member->name.' vào danh sách đề xuất.');
    }

    public function update(Request $request, Competition $competition, TalentCandidate $candidate, TalentJudging $judging)
    {
        abort_unless($candidate->competition_id === $competition->id, 404);
        $criteria = $competition->talentCriteria();
        $rules = [
            'school' => ['nullable', 'string', 'max:255'], 'role' => ['nullable', 'string', 'max:255'],
            'evidence' => ['nullable', 'string', 'max:5000'], 'highlights' => ['nullable', 'string', 'max:5000'], 'comments' => ['nullable', 'string', 'max:5000'],
            'votes_total' => ['nullable', 'integer', 'min:1', 'max:1000'], 'votes_for' => ['nullable', 'required_with:votes_total', 'integer', 'min:0', 'lte:votes_total'],
            'status' => ['required', Rule::in(array_keys(TalentCandidate::STATUSES))], 'scores' => ['nullable', 'array'],
        ];
        foreach ($criteria as $i => $item) $rules['scores.'.$i] = ['nullable', 'numeric', 'min:0', 'max:'.$item['max']];
        $data = $request->validate($rules, ['votes_for.lte' => 'Số phiếu đồng ý không được lớn hơn tổng số phiếu.', 'scores.*.max' => 'Điểm vượt quá điểm tối đa của tiêu chí.']);
        $data['scores'] = array_map(fn ($i) => filled($data['scores'][$i] ?? null) ? (float) $data['scores'][$i] : null, array_keys($criteria));
        if ($candidate->member_id) {
            // Thí sinh do BGK chấm: điểm và biểu quyết chỉ lấy từ phiếu BGK; chỉ duyệt khi đạt đủ điều kiện.
            unset($data['scores'], $data['votes_for'], $data['votes_total']);
            $result = $judging->summary($competition)->get($candidate->member_id);
            if ($data['status'] === 'approved' && $candidate->status !== 'approved' && !$result?->eligible) {
                throw ValidationException::withMessages(['status' => 'Chưa đủ điều kiện phê duyệt: cần từ 80% tổng điểm, ít nhất 2/3 BGK có mặt đồng ý và nằm trong 02 cá nhân cao nhất của BGK.']);
            }
        }
        $this->authorizeApproval($request, $competition, $candidate, $data['status']);
        $approved = $data['status'] === 'approved';
        $candidate->update($data + ['approved_by' => $approved ? $request->user()->id : null, 'approved_at' => $approved ? now() : null]);

        return back()->with('success', 'Đã lưu phiếu của '.$candidate->name.'.');
    }

    public function destroy(Request $request, Competition $competition, TalentCandidate $candidate)
    {
        abort_unless($candidate->competition_id === $competition->id, 404);
        $this->authorizeApproval($request, $competition, $candidate, $candidate->status);
        $candidate->delete();

        return back()->with('success', 'Đã gỡ '.$candidate->name.' khỏi danh sách.');
    }

    public function criteria(Request $request, Competition $competition)
    {
        abort_unless(CompetitionResultController::canApprove($request->user(), $competition), 403, 'Chỉ người có quyền phê duyệt được sửa tiêu chí.');
        $data = $request->validate([
            'criteria' => ['required', 'array', 'size:5'], 'criteria.*.name' => ['required', 'string', 'max:255'], 'criteria.*.max' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'criteria.*.indicators' => ['nullable', 'string', 'max:3000'],
        ], ['criteria.*.name.required' => 'Vui lòng nhập tên đủ 05 tiêu chí.']);
        $highest = fn (int $i) => TalentCandidate::where('competition_id', $competition->id)->get()->max(fn ($candidate) => (float) ($candidate->scores[$i] ?? 0));
        foreach (array_values($data['criteria']) as $i => $item) {
            if ($highest($i) > (float) $item['max']) throw ValidationException::withMessages(['criteria' => 'Điểm tối đa của "'.$item['name'].'" nhỏ hơn điểm đã chấm.']);
        }
        $criteria = array_map(fn ($item) => ['name' => $item['name'], 'max' => (float) $item['max'], 'indicators' => trim((string) ($item['indicators'] ?? ''))], array_values($data['criteria']));
        $competition->update(['result_settings' => array_replace($competition->result_settings ?? [], ['talent_criteria' => $criteria])]);

        return back()->with('success', 'Đã lưu 05 tiêu chí.');
    }

    /** Danh sách dự án Chung kết kèm điểm, hạng, thành viên và lựa chọn của từng giám khảo được phân công để lọc ngay trên trang. */
    private function finalistRows(Competition $competition, CompetitionScores $scores, CompetitionTableManager $tables, \Illuminate\Support\Collection $finalists, \Illuminate\Support\Collection $picks): array
    {
        $final = $scores->stage($competition, 'chung-ket');
        $semi = $scores->stage($competition, 'ban-ket');
        $members = DB::table($tables->table($competition, 'members'))->whereIn('project_id', $finalists->keys()->all() ?: [0])->orderBy('id')->get(['project_id', 'name'])->groupBy('project_id');
        [$assigned, $judgeNames] = $this->finalJudges($competition, $tables, $finalists->keys()->all());
        foreach ($finalists as $project) {
            $choices = $picks->get($project->id, collect());
            $project->judges = $assigned->get($project->id, collect())->filter(fn ($id) => isset($judgeNames[$id]))
                ->map(fn ($id) => (object) ['name' => $judgeNames[$id], 'choice' => $choices->get($id)])->sortBy('name')->values();
            $project->picked = $project->judges->filter(fn ($judge) => $judge->choice === true)->count();
            $project->members = collect($members[$project->id] ?? [])->pluck('name');
            foreach (['final' => $final, 'semi' => $semi] as $key => $stage) {
                $project->{$key.'_score'} = $stage->get($project->id)?->average;
                $project->{$key.'_rank'} = $stage->get($project->id)?->rank;
            }
        }
        $options = fn (string $field) => $finalists->pluck($field)->filter()->unique()->values();

        return [
            'finalists' => $finalists->sortBy(fn ($project) => sprintf('%06d|%06d|%s', $project->final_rank ?? 999999, $project->semi_rank ?? 999999, $project->code))->values(),
            'filterOptions' => [
                'audience' => ['Đối tượng', $competition->audiences()->pluck('name')->intersect($options('audience'))->values()],
                'category' => ['Lĩnh vực', $competition->categories()->pluck('name')->intersect($options('category'))->values()],
                'sender' => ['Sở / đơn vị cử', $options('sender')->sortBy(fn ($name) => \App\Models\CompetitionInstitution::sortKey($name), SORT_STRING)->values()],
            ],
        ];
    }

    /**
     * Mọi thành viên của các dự án Chung kết (theo bộ lọc), kèm phiếu từng giám khảo: giám khảo được phân công
     * chấm Chung kết mà chưa chấm thành viên vẫn hiện là "Chưa chấm".
     */
    private function memberScores(Competition $competition, CompetitionTableManager $tables, \Illuminate\Support\Collection $finalists, \Illuminate\Support\Collection $judged, \Illuminate\Support\Collection $picks, array $filters): array
    {
        $keyword = mb_strtolower(trim((string) ($filters['q'] ?? '')));
        $projects = $finalists
            ->when(filled($filters['audience_id'] ?? null), fn ($items) => $items->where('audience_id', (int) $filters['audience_id']))
            ->when(filled($filters['category_id'] ?? null), fn ($items) => $items->where('category_id', (int) $filters['category_id']))
            ->sortBy(fn ($project) => $project->audience.'|'.$project->category.'|'.$project->code);
        $ids = $projects->keys()->all() ?: [0];
        $members = DB::table($tables->table($competition, 'members'))->whereIn('project_id', $ids)->orderBy('id')->get()
            ->map(function ($member) { $member->data = json_decode($member->data ?: '{}', true) ?: []; return $member; });
        $sheets = TalentMemberScore::where('competition_id', $competition->id)->whereIn('project_id', $ids)->get()->groupBy('member_id');
        [$assigned, $judgeNames] = $this->finalJudges($competition, $tables, $ids);

        $rows = $members->map(function ($member) use ($sheets, $assigned, $judgeNames, $judged, $picks) {
            $mine = ($sheets[$member->id] ?? collect())->keyBy('judge_id');
            $judgeIds = $assigned->get($member->project_id, collect())->merge($mine->keys())->map(fn ($id) => (int) $id)->unique();
            $member->judges = $judgeIds->filter(fn ($id) => isset($judgeNames[$id]))->map(fn ($id) => (object) [
                'name' => $judgeNames[$id], 'total' => $mine->get($id)?->total, 'agree' => (bool) $mine->get($id)?->agree,
                'choice' => $picks->get($member->project_id, collect())->get($id),
            ])->sortBy('name')->values();
            $member->result = $judged->get($member->id);

            return $member;
        })
            ->when($keyword !== '', fn ($items) => $items->filter(fn ($member) => str_contains(mb_strtolower($member->name.' '.($projects[$member->project_id]->code ?? '').' '.($projects[$member->project_id]->title ?? '')), $keyword)))
            ->when(($filters['scored'] ?? null) === 'yes', fn ($items) => $items->filter(fn ($member) => $member->result))
            ->when(($filters['scored'] ?? null) === 'no', fn ($items) => $items->reject(fn ($member) => $member->result))
            ->when(($filters['scored'] ?? null) === 'eligible', fn ($items) => $items->filter(fn ($member) => $member->result?->eligible));

        $groups = $rows->groupBy('project_id');

        return [
            'projectRows' => $projects->filter(fn ($project) => $groups->has($project->id))->values(), 'memberGroups' => $groups,
            'memberCount' => $rows->count(), 'scoredCount' => $rows->filter(fn ($member) => $member->result)->count(),
            'eligibleCount' => $rows->filter(fn ($member) => $member->result?->eligible)->count(),
        ];
    }

    /** Giám khảo được phân công chấm Chung kết: [[project_id => [judge_id, ...]], [judge_id => tên]]. */
    private function finalJudges(Competition $competition, CompetitionTableManager $tables, array $projectIds): array
    {
        $pivot = $tables->table($competition, 'final_judge');
        $assigned = \Illuminate\Support\Facades\Schema::hasTable($pivot)
            ? DB::table($pivot)->whereIn('project_id', $projectIds ?: [0])->get(['project_id', 'judge_id'])->groupBy('project_id')->map(fn ($rows) => $rows->pluck('judge_id')->map(fn ($id) => (int) $id))
            : collect();

        return [$assigned, DB::table($tables->table($competition, 'judges'))->pluck('name', 'id')];
    }

    /** Dự án vào Chung kết: đã được duyệt vào Chung kết hoặc đang ở Vòng chung kết. */
    private function finalists(Competition $competition, CompetitionScores $scores, \Illuminate\Support\Collection $projects): \Illuminate\Support\Collection
    {
        $approved = $scores->results($competition)->filter(fn ($result) => $result->final_status === 'approved')->keys()->all();
        $finalRound = (int) ($scores->round($competition, 'chung-ket')?->id ?? 0);

        return $projects->filter(fn ($project) => in_array($project->id, $approved) || ($finalRound && $project->round_id === $finalRound));
    }

    private function authorizeApproval(Request $request, Competition $competition, TalentCandidate $candidate, string $status): void
    {
        if (!in_array('approved', [$candidate->status, $status], true) || CompetitionResultController::canApprove($request->user(), $competition)) return;
        throw ValidationException::withMessages(['status' => 'Chỉ người có quyền phê duyệt mới được duyệt hoặc sửa phiếu đã duyệt.']);
    }
}
