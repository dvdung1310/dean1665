<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Competition, CompetitionResult, User};
use App\Services\{CompetitionScores, CompetitionTableManager};
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\{Rule, ValidationException};

/** Xét chọn dự án vào Chung kết, xét giải và cấu hình số suất, mức thưởng. */
class CompetitionResultController extends Controller
{
    public const TABS = ['chung-ket' => 'Xét chọn Chung kết', 'giai-thuong' => 'Xét giải'];

    private const PER_PAGE = 50;

    public function index(Request $request, Competition $competition, CompetitionScores $scores)
    {
        $tab = $this->tab($request);
        $statuses = $tab === 'chung-ket' ? ['none' => 'Chưa xét'] + CompetitionResult::FINAL_STATUSES : ['none' => 'Chưa có giải'] + CompetitionResult::AWARDS;
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:200'], 'category_id' => ['nullable', 'integer'], 'audience_id' => ['nullable', 'integer'],
            'province_id' => ['nullable', 'integer'], 'institution_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_keys($statuses))], 'sort' => ['nullable', Rule::in(CompetitionController::SCORE_SORTS)],
        ]);
        $audienceId = (int) ($filters['audience_id'] ?? 0) ?: null;
        $results = $scores->results($competition);
        $projects = $this->candidates($competition, $scores, $tab);
        $counts = [
            'approved' => $projects->filter(fn ($project) => $this->status($results->get($project->id), $tab) === 'approved')->countBy('audience_id'),
            'total' => $projects->countBy('audience_id'),
        ];
        $keyword = mb_strtolower(trim((string) ($filters['q'] ?? '')));
        $locationIds = null;
        if (filled($filters['province_id'] ?? null) || filled($filters['institution_id'] ?? null)) {
            $query = DB::table(app(CompetitionTableManager::class)->table($competition, 'projects'));
            CompetitionController::filterProjectsByInstitution($query, $competition, $filters);
            $locationIds = $query->pluck('id')->map(fn ($id) => (int) $id)->all();
        }
        $value = fn ($project) => $tab === 'chung-ket' ? $results->get($project->id)?->final_status : $results->get($project->id)?->award_level;
        $projects = $projects
            ->when($keyword !== '', fn ($items) => $items->filter(fn ($project) => str_contains(mb_strtolower($project->id.' '.$project->code.' '.$project->title), $keyword)))
            ->when(filled($filters['category_id'] ?? null), fn ($items) => $items->where('category_id', (int) $filters['category_id']))
            ->when($audienceId, fn ($items) => $items->where('audience_id', $audienceId))
            ->when($locationIds !== null, fn ($items) => $items->filter(fn ($project) => in_array($project->id, $locationIds, true)))
            ->when(filled($filters['status'] ?? null), fn ($items) => $items->filter(fn ($project) => ($value($project) ?? 'none') === $filters['status']));
        $projects = match ($filters['sort'] ?? null) {
            // Dự án chưa có điểm luôn ở cuối.
            'score_desc' => $projects->sortBy(fn ($project) => [$project->average === null, -($project->average ?? 0)])->values(),
            'score_asc' => $projects->sortBy(fn ($project) => [$project->average === null, $project->average ?? 0])->values(),
            default => $scores->ranked($competition, $projects),
        };
        $page = LengthAwarePaginator::resolveCurrentPage();
        $projects = new LengthAwarePaginator($projects->forPage($page, self::PER_PAGE)->values(), $projects->count(), self::PER_PAGE, $page, ['path' => $request->url(), 'query' => $request->query()]);

        return view('admin.competitions.results.index', [
            'competition' => $competition, 'tab' => $tab, 'tabs' => self::TABS, 'projects' => $projects, 'results' => $results, 'counts' => $counts,
            'audiences' => $competition->audiences()->get(), 'audienceId' => $audienceId, 'canApprove' => self::canApprove($request->user(), $competition),
            'filters' => $filters, 'statuses' => $statuses, 'categories' => $competition->categories()->pluck('name', 'id'),
            'provinces' => $competition->provincesByName(), 'institutions' => $competition->institutionsByName(),
        ]);
    }

    /** Nhãn các trường kết quả cho nhật ký hệ thống. */
    private const FIELD_LABELS = [
        'final_status' => 'Xét chọn Chung kết', 'final_note' => 'Ghi chú xét chọn', 'award_level' => 'Giải thưởng', 'award_form' => 'Hình thức khen thưởng',
        'award_amount' => 'Mức thưởng', 'award_source' => 'Nguồn kinh phí', 'award_status' => 'Trạng thái giải thưởng',
    ];

    private static function fieldText(string $field, mixed $value): string
    {
        if ($value === null || $value === '') return '';

        return (string) match ($field) {
            'final_status' => CompetitionResult::FINAL_STATUSES[$value] ?? $value,
            'award_level' => CompetitionResult::AWARDS[$value] ?? $value,
            'award_status' => CompetitionResult::AWARD_STATUSES[$value] ?? $value,
            'award_source' => CompetitionResult::SOURCES[$value] ?? $value,
            'award_amount' => number_format((int) $value, 0, ',', '.').' đ',
            default => $value,
        };
    }

    public function update(Request $request, Competition $competition, CompetitionScores $scores)
    {
        $tab = $this->tab($request);
        $canApprove = self::canApprove($request->user(), $competition);
        $data = $request->validate([
            'results' => ['required', 'array', 'max:'.self::PER_PAGE],
            'results.*.final_status' => ['nullable', Rule::in(array_keys(CompetitionResult::FINAL_STATUSES))],
            'results.*.final_note' => ['nullable', 'string', 'max:2000'],
            'results.*.award_level' => ['nullable', Rule::in(array_keys(CompetitionResult::AWARDS))],
            'results.*.award_form' => ['nullable', 'string', 'max:255'],
            'results.*.award_amount' => ['nullable', 'integer', 'min:0', 'max:10000000000'],
            'results.*.award_source' => ['nullable', Rule::in(array_keys(CompetitionResult::SOURCES))],
            'results.*.award_status' => ['nullable', Rule::in(array_keys(CompetitionResult::AWARD_STATUSES))],
        ], ['results.required' => 'Không có mục nào được phép sửa trên trang này.']);
        $projects = $this->candidates($competition, $scores, $tab);
        $existing = $scores->results($competition);
        $fields = $tab === 'chung-ket' ? ['final_status', 'final_note'] : ['award_level', 'award_form', 'award_amount', 'award_source', 'award_status'];

        DB::transaction(function () use ($data, $projects, $existing, $fields, $tab, $canApprove, $competition, $request) {
            foreach ($data['results'] as $id => $input) {
                $project = $projects->get((int) $id);
                if (!$project) throw ValidationException::withMessages(['results' => 'Có dự án không thuộc danh sách xét. Hãy tải lại trang.']);
                $result = $existing->get($project->id) ?? new CompetitionResult(['competition_id' => $competition->id, 'project_id' => $project->id]);
                $before = $this->status($result, $tab);
                $values = array_map(fn ($value) => filled($value) ? (is_string($value) ? trim($value) : $value) : null, array_intersect_key($input, array_flip($fields)) + array_fill_keys($fields, null));
                if ($tab === 'giai-thuong') {
                    // Không có giải thì không giữ thông tin khen thưởng.
                    $values = $values['award_level'] ? ['award_status' => $values['award_status'] ?? 'proposed'] + $values : array_fill_keys($fields, null);
                    if ($values['award_amount'] !== null) $values['award_amount'] = (int) $values['award_amount'];
                    // Chốt mức thưởng khi duyệt để thay đổi cấu hình sau này không làm đổi giải đã duyệt.
                    if ($values['award_status'] === 'approved') $values['award_amount'] ??= $competition->awardAmounts()[$values['award_level']];
                }
                $result->fill($values);
                if (!$result->isDirty($fields)) continue;
                $changes = collect($fields)->filter(fn ($field) => $result->isDirty($field))
                    ->mapWithKeys(fn ($field) => [self::FIELD_LABELS[$field] => [self::fieldText($field, $result->getOriginal($field)), self::fieldText($field, $result->{$field})]])->all();
                $after = $this->status($result, $tab);
                if (!$canApprove && in_array('approved', [$before, $after], true)) {
                    throw ValidationException::withMessages(['results' => $project->code.': chỉ người có quyền phê duyệt mới được duyệt hoặc sửa mục đã duyệt.']);
                }
                if ($tab === 'chung-ket') $this->requireAdjustmentReason($competition, $project, $result);
                $prefix = $tab === 'chung-ket' ? 'final' : 'award';
                $result->fill([$prefix.'_approved_by' => $after === 'approved' ? $request->user()->id : null, $prefix.'_approved_at' => $after === 'approved' ? now() : null])->save();
                $round = DB::table(app(\App\Services\CompetitionTableManager::class)->table($competition, 'projects'))->where('id', $project->id)->value('current_round_id');
                if ($tab === 'chung-ket' && $before !== $after) self::syncRound($competition, $project->id, $after === 'approved');
                $activity = app(\App\Services\ProjectActivityLog::class);
                $activity->record($competition, $project->id, 'result', self::TABS[$tab].': '.implode(', ', array_map(fn ($pair) => $pair[1] ?: 'bỏ trống', array_slice($changes, 0, 1))), $changes);
                $activity->recordRound($competition, $project->id, (int) $round, (int) DB::table(app(\App\Services\CompetitionTableManager::class)->table($competition, 'projects'))->where('id', $project->id)->value('current_round_id'), 'Tự động theo kết quả xét chọn Chung kết');
            }
        });

        return back()->with('success', 'Đã lưu '.mb_strtolower(self::TABS[$tab]).'.');
    }

    public function settings(Request $request, Competition $competition)
    {
        abort_unless(self::canApprove($request->user(), $competition), 403, 'Chỉ người có quyền phê duyệt được sửa số suất và mức thưởng.');
        $data = $request->validate([
            'final_slots' => ['nullable', 'array'], 'final_slots.*' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'category_slots' => ['nullable', 'array'], 'category_slots.*' => ['nullable', 'array'], 'category_slots.*.*' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'award_amounts' => ['sometimes', 'array:'.implode(',', array_keys(CompetitionResult::AWARDS))], 'award_amounts.*' => ['nullable', 'integer', 'min:0', 'max:10000000000'],
        ], [
            'final_slots.*.integer' => 'Số suất của khối phải là số nguyên.', 'category_slots.*.*.integer' => 'Số suất theo lĩnh vực phải là số nguyên.',
        ]);
        $audiences = $competition->audiences()->pluck('name', 'id');
        $categories = $competition->categories()->pluck('id')->flip();
        $clean = fn ($values) => collect($values ?? [])->filter(fn ($value) => filled($value))->map(fn ($value) => (int) $value);
        $changes = [];
        if ($request->has('final_slots')) $changes['final_slots'] = $clean($data['final_slots'] ?? [])->intersectByKeys($audiences)->all();
        if ($request->has('category_slots')) {
            $changes['category_slots'] = collect($data['category_slots'] ?? [])->intersectByKeys($audiences)
                ->map(fn ($values) => $clean($values)->intersectByKeys($categories)->all())->filter()->all();
        }
        if ($request->has('award_amounts')) $changes['award_amounts'] = $clean($data['award_amounts'] ?? [])->all();

        $settings = array_replace($competition->result_settings ?? [], $changes);
        $preview = (clone $competition)->forceFill(['result_settings' => $settings]);
        // THCS, THPT: tối đa 30 dự án/khối theo Thể lệ (kể cả sau khi chuyển suất giữa lĩnh vực).
        foreach (app(\App\Services\SlotTransfers::class)->audiences($competition) as $audience) {
            $cap = $preview->finalSlots($audience->id);
            if ($cap !== null && $cap > \App\Services\SlotTransfers::MAX_PER_AUDIENCE) {
                throw ValidationException::withMessages(['final_slots' => $audience->name.' tối đa '.\App\Services\SlotTransfers::MAX_PER_AUDIENCE.' dự án.']);
            }
        }
        foreach ($settings['category_slots'] ?? [] as $audienceId => $slots) {
            $cap = $preview->finalSlots((int) $audienceId);
            if ($cap !== null && array_sum($slots) > $cap) {
                throw ValidationException::withMessages(['category_slots' => 'Tổng suất theo lĩnh vực của '.$audiences[$audienceId].' ('.array_sum($slots).') vượt số suất của khối ('.$cap.').']);
            }
        }
        $competition->update(['result_settings' => $settings]);

        return back()->with('success', 'Đã lưu cấu hình số suất'.(isset($changes['award_amounts']) ? ' và mức thưởng.' : '.'));
    }

    /**
     * Đã duyệt vào Chung kết thì vòng thi hiện tại của dự án chuyển sang Vòng chung kết;
     * bỏ duyệt thì trả dự án về Vòng bán kết (chỉ khi dự án đang ở Vòng chung kết).
     */
    public static function syncRound(Competition $competition, int $projectId, bool $approved): void
    {
        $tables = app(CompetitionTableManager::class);
        $rounds = DB::table($tables->table($competition, 'rounds'))->pluck('id', 'name');
        $final = $rounds['Vòng chung kết'] ?? null;
        $semifinal = $rounds['Vòng bán kết'] ?? null;
        if (!$final) return;
        $projects = DB::table($tables->table($competition, 'projects'))->where('id', $projectId);
        if ($approved) $projects->update(['current_round_id' => $final, 'updated_at' => now()]);
        elseif ($semifinal) $projects->where('current_round_id', $final)->update(['current_round_id' => $semifinal, 'updated_at' => now()]);
    }

    public static function canApprove(User $user, Competition $competition): bool
    {
        return $user->hasCompetitionPermission($competition, 'submissions.results.approve') || $user->hasCompetitionPermission($competition, 'competition.approve_results');
    }

    /** Chọn dự án ngoài số suất, hoặc bỏ dự án trong số suất, đều phải ghi lý do điều chỉnh. */
    private function requireAdjustmentReason(Competition $competition, object $project, CompetitionResult $result): void
    {
        $slots = $competition->finalSlots($project->audience_id);
        if ($slots === null || !$result->final_status || filled($result->final_note)) return;
        $within = $project->rank !== null && $project->rank <= $slots;
        $chosen = $result->final_status !== 'rejected';
        if ($chosen !== $within) {
            throw ValidationException::withMessages(['results' => $project->code.': '.($chosen ? 'ngoài '.$slots.' suất của khối nhưng được chọn' : 'trong '.$slots.' suất của khối nhưng không được chọn').', vui lòng ghi lý do điều chỉnh.']);
        }
    }

    private function candidates(Competition $competition, CompetitionScores $scores, string $tab): \Illuminate\Support\Collection
    {
        return $tab === 'chung-ket' ? $scores->stage($competition, 'ban-ket') : $scores->awardCandidates($competition, $scores->results($competition));
    }

    private function status(?CompetitionResult $result, string $tab): ?string
    {
        return $tab === 'chung-ket' ? $result?->final_status : $result?->award_status;
    }

    private function tab(Request $request): string
    {
        return isset(self::TABS[$request->input('muc')]) ? $request->input('muc') : 'chung-ket';
    }
}
