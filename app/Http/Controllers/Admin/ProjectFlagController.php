<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Competition, ProjectFlag};
use App\Services\{CompetitionTableManager, ProjectFlagScanner};
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Mục gắn cờ riêng: chỉ liệt kê dự án có cờ, lý do, liên kết dự án liên quan và lịch sử xử lý. */
class ProjectFlagController extends Controller
{
    public function index(Request $request, Competition $competition, ProjectFlagScanner $scanner, CompetitionTableManager $tables)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'resolved', 'removed', ...array_keys(ProjectFlag::STATUSES)])],
            'type' => ['nullable', Rule::in(array_keys(ProjectFlag::TYPES))],
            'q' => ['nullable', 'string', 'max:200'],
        ]);
        $scanner->sync($competition);

        $projectsTable = $tables->table($competition, 'projects');
        $all = ProjectFlag::where('competition_id', $competition->id)->with(['events.user', 'resolver', 'creator'])->get();
        $existing = DB::table($projectsTable)->whereIn('id', $all->pluck('project_id')->unique())->get(['id', 'code', 'title', 'status', 'data'])->keyBy('id');
        $all = $all->filter(fn ($flag) => $existing->has($flag->project_id));
        // Cờ tự động mà dữ liệu đã được sửa thì không còn hiện trong danh sách; xem lại qua bộ lọc "Đã gỡ cờ".
        $removed = $all->filter(fn ($flag) => $flag->auto && !$flag->still_detected);
        $all = ($filters['status'] ?? null) === 'removed' ? $removed : $all->diff($removed);

        $counts = [
            'projects' => $all->pluck('project_id')->unique()->count(),
            'pending' => $all->reject->isResolved()->pluck('project_id')->unique()->count(),
            'resolved_only' => $all->groupBy('project_id')->filter(fn ($flags) => $flags->every->isResolved())->count(),
            'removed' => $removed->pluck('project_id')->unique()->count(),
        ] + collect(ProjectFlag::STATUSES)->map(fn ($label, $status) => $all->where('status', $status)->count())->all();
        $typeCounts = $all->countBy('type');

        $flags = $all->filter(function ($flag) use ($filters) {
            $status = $filters['status'] ?? null;
            if ($status === 'pending' && $flag->isResolved()) return false;
            if ($status === 'resolved' && !$flag->isResolved()) return false;
            if ($status && isset(ProjectFlag::STATUSES[$status]) && $flag->status !== $status) return false;
            return empty($filters['type']) || $flag->type === $filters['type'];
        });
        if (filled($filters['q'] ?? null)) {
            $keyword = Str::lower(trim($filters['q']));
            $flags = $flags->filter(function ($flag) use ($existing, $keyword) {
                $project = $existing[$flag->project_id];
                return Str::contains(Str::lower($project->code.' '.$project->title), $keyword);
            });
        }

        $groups = $flags->groupBy('project_id')->map(function ($projectFlags, $projectId) use ($existing) {
            $project = $existing[$projectId];
            $project->data = is_array($project->data) ? $project->data : (json_decode($project->data ?: '{}', true) ?: []);
            return (object) [
                'project' => $project,
                'flags' => $projectFlags->sortBy(fn ($flag) => [$flag->isResolved() ? 1 : 0, -$flag->id])->values(),
                'pending' => $projectFlags->reject->isResolved()->count(),
                'latest' => $projectFlags->max('updated_at'),
            ];
        })->sortBy(fn ($group) => [$group->pending ? 0 : 1, -optional($group->latest)->getTimestamp()])->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $groups = new LengthAwarePaginator($groups->forPage($page, 20)->values(), $groups->count(), 20, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);
        $competitions = Competition::whereIn('id', $groups->getCollection()->flatMap(fn ($group) => $group->flags->flatMap(fn ($flag) => collect($flag->details['links'] ?? [])->pluck('competition_id')))->unique())->get()->keyBy('id');

        $canEdit = self::canEdit($request->user(), $competition);

        return view('admin.competitions.flags.index', compact('competition', 'groups', 'filters', 'counts', 'typeCounts', 'competitions', 'canEdit'));
    }

    public static function canEdit(?\App\Models\User $user, Competition $competition): bool
    {
        return $user && collect(['competition.flags', 'submissions.projects.edit', 'submissions.rounds.manage'])
            ->contains(fn ($permission) => $user->hasCompetitionPermission($competition, $permission));
    }

    public function update(Request $request, Competition $competition, ProjectFlag $flag, ProjectFlagScanner $scanner)
    {
        abort_unless($flag->competition_id === $competition->id, 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ProjectFlag::STATUSES))],
            'note' => [Rule::requiredIf(in_array($request->input('status'), ProjectFlag::RESOLVED, true)), 'nullable', 'string', 'max:2000'],
        ], ['note.required' => 'Vui lòng ghi kết quả xác minh khi kết luận cờ.']);
        if ($data['status'] === $flag->status && blank($data['note'] ?? null)) {
            return back()->withErrors(['status' => 'Trạng thái không thay đổi.']);
        }

        DB::transaction(function () use ($competition, $flag, $data, $scanner, $request) {
            $scanner->event($flag, $flag->status, $data['status'], $data['note'] ?? null, $request->user()->id);
            app(\App\Services\ProjectActivityLog::class)->record($competition, (int) $flag->project_id, 'flag',
                $flag->typeLabel().': '.(ProjectFlag::STATUSES[$data['status']] ?? $data['status']),
                $data['status'] !== $flag->status ? ['Trạng thái cờ' => [$flag->statusLabel(), ProjectFlag::STATUSES[$data['status']] ?? $data['status']]] : [], $data['note'] ?? null);
            $resolved = in_array($data['status'], ProjectFlag::RESOLVED, true);
            $flag->update([
                'status' => $data['status'],
                'note' => filled($data['note'] ?? null) ? $data['note'] : $flag->note,
                'resolved_by' => $resolved ? $request->user()->id : null,
                'resolved_at' => $resolved ? ($flag->isResolved() && $flag->status === $data['status'] ? $flag->resolved_at : now()) : null,
            ]);
        });

        return back()->with('success', 'Đã cập nhật trạng thái gắn cờ. Lịch sử gắn cờ vẫn được lưu lại.');
    }

    public function store(Request $request, Competition $competition, ProjectFlagScanner $scanner, CompetitionTableManager $tables)
    {
        $data = $request->validate([
            'project' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(array_keys(ProjectFlag::TYPES))],
            'reason' => ['required', 'string', 'max:2000'],
        ], ['project.required' => 'Vui lòng nhập mã dự án.', 'reason.required' => 'Vui lòng ghi lý do gắn cờ.']);
        $table = $tables->table($competition, 'projects');
        $project = DB::table($table)->where('status', '!=', 'hidden')
            ->where(fn ($q) => ctype_digit($data['project']) ? $q->where('id', (int) $data['project'])->orWhere('code', $data['project']) : $q->where('code', trim($data['project'])))
            ->first(['id']);
        if (!$project) return back()->withErrors(['project' => 'Không tìm thấy dự án với mã này trong cuộc thi.'])->withInput();

        DB::transaction(function () use ($competition, $project, $data, $scanner, $request) {
            $flag = ProjectFlag::create([
                'competition_id' => $competition->id, 'project_id' => $project->id, 'type' => $data['type'],
                'signature' => (string) Str::uuid(), 'reason' => $data['reason'], 'details' => ['lines' => [], 'links' => []],
                'status' => 'open', 'auto' => false, 'still_detected' => true, 'detected_at' => now(), 'last_detected_at' => now(),
                'created_by' => $request->user()->id,
            ]);
            $scanner->event($flag, null, 'open', 'Ban Tổ chức gắn cờ: '.$data['reason'], $request->user()->id);
        });

        return back()->with('success', 'Đã gắn cờ dự án để kiểm tra.');
    }
}
