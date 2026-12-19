<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Competition, JudgePanel, JudgePanelMember};
use App\Services\CompetitionTableManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

/** Cấu hình Tổ chấm thi: lĩnh vực phụ trách, tổ trưởng, tổ phó và thành viên. */
class JudgePanelController extends Controller
{
    public function index(Competition $competition, CompetitionTableManager $tables)
    {
        $panels = $competition->judgePanels()->with('members')->get();
        $judges = $this->judges($competition, $tables);
        $categories = $competition->categories()->pluck('name', 'id');
        $audiences = $competition->audiences()->pluck('name', 'id');
        $panelCounts = $panels->flatMap->members->countBy('judge_id');

        return view('admin.competitions.panels.index', compact('competition', 'panels', 'judges', 'categories', 'audiences', 'panelCounts'));
    }

    public function create(Competition $competition, CompetitionTableManager $tables)
    {
        return $this->form($competition, new JudgePanel(['audience_ids' => [], 'category_ids' => []]), $tables);
    }

    public function store(Request $request, Competition $competition, CompetitionTableManager $tables)
    {
        [$data, $members] = $this->validated($request, $competition, $tables);
        DB::transaction(function () use ($competition, $data, $members) {
            $panel = $competition->judgePanels()->create($data + ['sort_order' => (int) $competition->judgePanels()->max('sort_order') + 1]);
            $panel->members()->createMany($members);
        });

        return redirect()->route('admin.competitions.panels.index', $competition)->with('success', 'Đã tạo '.$data['name'].'.');
    }

    public function edit(Competition $competition, JudgePanel $panel, CompetitionTableManager $tables)
    {
        abort_unless($panel->competition_id === $competition->id, 404);
        return $this->form($competition, $panel->load('members'), $tables);
    }

    public function update(Request $request, Competition $competition, JudgePanel $panel, CompetitionTableManager $tables)
    {
        abort_unless($panel->competition_id === $competition->id, 404);
        [$data, $members] = $this->validated($request, $competition, $tables);
        DB::transaction(function () use ($panel, $data, $members) {
            $panel->update($data);
            $panel->members()->delete();
            $panel->members()->createMany($members);
        });

        return redirect()->route('admin.competitions.panels.index', $competition)->with('success', 'Đã cập nhật '.$panel->name.'.');
    }

    public function destroy(Competition $competition, JudgePanel $panel)
    {
        abort_unless($panel->competition_id === $competition->id, 404);
        $panel->delete();

        return redirect()->route('admin.competitions.panels.index', $competition)->with('success', 'Đã xóa '.$panel->name.'.');
    }

    private function form(Competition $competition, JudgePanel $panel, CompetitionTableManager $tables)
    {
        $judges = $this->judges($competition, $tables);
        $categories = $competition->categories()->pluck('name', 'id');
        $audiences = $competition->audiences()->pluck('name', 'id');
        $roles = $panel->exists ? $panel->members->pluck('role', 'judge_id') : collect();
        // Các tổ khác mà mỗi cán bộ đang tham gia (một cán bộ có thể ở nhiều tổ).
        $otherPanels = JudgePanelMember::query()->join('judge_panels', 'judge_panels.id', '=', 'judge_panel_members.judge_panel_id')
            ->where('judge_panels.competition_id', $competition->id)
            ->when($panel->exists, fn ($query) => $query->where('judge_panels.id', '!=', $panel->id))
            ->get(['judge_panel_members.judge_id', 'judge_panels.name'])->groupBy('judge_id')->map(fn ($rows) => $rows->pluck('name')->all());

        return view('admin.competitions.panels.form', compact('competition', 'panel', 'judges', 'categories', 'audiences', 'roles', 'otherPanels'));
    }

    /** @return array{0: array, 1: array} */
    private function validated(Request $request, Competition $competition, CompetitionTableManager $tables): array
    {
        $judgeIds = DB::table($tables->table($competition, 'judges'))->pluck('id')->map(fn ($id) => (int) $id)->all();
        $roleCounts = fn () => collect($request->input('roles', []))->filter(fn ($role, $judgeId) => filled($role) && in_array((int) $judgeId, $judgeIds, true))->countBy();
        $data = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:150'],
            'audience_ids' => ['nullable', 'array'],
            'audience_ids.*' => ['integer', Rule::in($competition->audiences()->pluck('id')->all())],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', Rule::in($competition->categories()->pluck('id')->all())],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['nullable', Rule::in(array_keys(JudgePanelMember::ROLES))],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => 'Vui lòng nhập tên tổ.',
            'roles.*.in' => 'Vai trò không hợp lệ.',
        ])->after(function ($validator) use ($roleCounts) {
            $counts = $roleCounts();
            if ($counts->sum() === 0) $validator->errors()->add('roles', 'Vui lòng chọn ít nhất một cán bộ cho tổ.');
            if (($counts['leader'] ?? 0) > 1) $validator->errors()->add('roles', 'Mỗi tổ chỉ có một tổ trưởng.');
        })->validate();

        $members = collect($data['roles'] ?? [])->filter()
            ->filter(fn ($role, $judgeId) => in_array((int) $judgeId, $judgeIds, true))
            ->map(fn ($role, $judgeId) => ['judge_id' => (int) $judgeId, 'role' => $role])->values();

        return [[
            'name' => $data['name'],
            'audience_ids' => collect($data['audience_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values()->all(),
            'category_ids' => collect($data['category_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values()->all(),
            'note' => $data['note'] ?? null,
        ], $members->all()];
    }

    private function judges(Competition $competition, CompetitionTableManager $tables)
    {
        return DB::table($tables->table($competition, 'judges'))->orderBy('name')->get(['id', 'name', 'email']);
    }
}
