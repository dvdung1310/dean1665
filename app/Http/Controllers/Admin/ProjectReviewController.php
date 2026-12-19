<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Competition, ProjectReview};
use App\Services\{CompetitionTableManager, ProjectReviews};
use App\Services\Reports\EligibilityReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Màn hình thẩm định hồ sơ của Ban Tổ chức. */
class ProjectReviewController extends Controller
{
    private const DECISION_FILTERS = ['none' => 'Chưa thẩm định', ...ProjectReview::DECISIONS, 'supplemented' => 'Đơn vị đã bổ sung', 'moved' => 'Đã chuyển lĩnh vực'];

    public function index(Request $request, Competition $competition, CompetitionTableManager $tables)
    {
        [$query, $filters, $reviews, $counts] = $this->filteredProjects($request, $competition, $tables);
        $perPage = (int) ($filters['per_page'] ?? 20);
        $table = $tables->table($competition, 'projects');
        $query->select($table.'.*')->selectSub(DB::table($tables->table($competition, 'scores'))->selectRaw('AVG(total_score)')->whereColumn('project_id', $table.'.id'), 'average_score');
        CompetitionController::orderByScore($query, $filters['sort'] ?? null, $table, unscoredAsZero: true);
        $projects = $query->paginate($perPage)->withQueryString();
        $projects->getCollection()->transform(function ($project) use ($reviews) {
            $project->data = json_decode($project->data ?: '{}', true) ?: [];
            $project->review = $reviews->get($project->id);
            return $project;
        });
        $categories = $competition->categories()->pluck('name', 'id');
        $audiences = $competition->audiences;
        $institutions = $competition->institutionsByName();
        $provinces = $competition->provincesByName();
        $rounds = DB::table($tables->table($competition, 'rounds'))->orderBy('sort_order')->orderBy('id')->pluck('name', 'id');
        $canEdit = self::canEdit($competition);

        return view('admin.competitions.reviews.index', compact('competition', 'projects', 'filters', 'counts', 'categories', 'audiences', 'institutions', 'provinces', 'rounds', 'perPage', 'canEdit'));
    }

    /** Báo cáo 02 – Bảng thẩm định tính hợp lệ, theo đúng bộ lọc của màn hình thẩm định. */
    public function export(Request $request, Competition $competition, CompetitionTableManager $tables, EligibilityReport $report)
    {
        [$query, $filters] = $this->filteredProjects($request, $competition, $tables);
        $projects = $query->orderBy('submitted_at')->orderBy('id')->get();
        $book = $report->build($competition, $projects, $this->filterNote($competition, $filters, $tables));
        $filename = '02-bang-tham-dinh-hop-le-'.$competition->slug.'-'.now()->format('Ymd-His').'.xlsx';

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function filterNote(Competition $competition, array $filters, CompetitionTableManager $tables): string
    {
        $names = [
            'category_id' => ['Lĩnh vực', fn ($id) => $competition->categories()->whereKey($id)->value('name')],
            'audience_id' => ['Đối tượng', fn ($id) => $competition->audiences()->whereKey($id)->value('name')],
            'province_id' => ['Đơn vị', fn ($id) => $competition->provinces()->whereKey($id)->value('name')],
            'institution_id' => ['Trường', fn ($id) => $competition->institutions()->whereKey($id)->value('name')],
            'current_round_id' => ['Vòng', fn ($id) => DB::table($tables->table($competition, 'rounds'))->where('id', $id)->value('name')],
            'decision' => ['Kết quả', fn ($key) => self::DECISION_FILTERS[$key]],
        ];

        return collect($names)->filter(fn ($item, $field) => filled($filters[$field] ?? null))
            ->map(fn ($item, $field) => $item[0].': '.$item[1]($filters[$field]))
            ->when(filled($filters['q'] ?? null), fn ($notes) => $notes->prepend('Từ khóa "'.$filters['q'].'"'))
            ->implode('; ');
    }

    /** Dự án đang thẩm định theo bộ lọc (dùng chung cho danh sách và bản xuất Excel). */
    private function filteredProjects(Request $request, Competition $competition, CompetitionTableManager $tables): array
    {
        $filters = $request->validate([
            'decision' => ['nullable', Rule::in(array_keys(self::DECISION_FILTERS))],
            'q' => ['nullable', 'string', 'max:200'],
            'category_id' => ['nullable', 'integer'],
            'audience_id' => ['nullable', 'integer'],
            'institution_id' => ['nullable', 'integer'],
            'province_id' => ['nullable', 'integer'],
            'current_round_id' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', Rule::in([20, 50, 100, 200, 300, 400, 500])],
            'sort' => ['nullable', Rule::in(CompetitionController::SCORE_SORTS)],
        ]);
        $table = $tables->table($competition, 'projects');
        // Chỉ dự án đã được chuyển sang trạng thái "Thẩm định".
        $query = DB::table($table)->where('status', 'reviewed');
        if (filled($filters['q'] ?? null)) {
            $keyword = trim($filters['q']);
            $query->where(fn ($q) => $q->where('title', 'like', "%$keyword%")->orWhere('code', 'like', "%$keyword%"));
        }
        foreach (['category_id', 'audience_id', 'current_round_id'] as $field) {
            if (filled($filters[$field] ?? null)) $query->where($field, (int) $filters[$field]);
        }
        CompetitionController::filterProjectsByInstitution($query, $competition, $filters);

        // Đếm theo kết quả thẩm định trên tập đã lọc (trừ chính bộ lọc kết quả).
        $reviews = ProjectReview::where('competition_id', $competition->id)->get()->keyBy('project_id');
        $ids = (clone $query)->pluck('id');
        $matches = fn (string $decision, $review) => match ($decision) {
            'none' => !$review?->decision,
            'supplemented' => $review?->decision === 'supplement' && $review->supplemented_at,
            'moved' => (bool) $review?->categoryChanged(),
            default => $review?->decision === $decision,
        };
        $counts = ['all' => $ids->count()];
        foreach (['none', ...array_keys(ProjectReview::DECISIONS), 'supplemented', 'moved'] as $decision) {
            $counts[$decision] = $ids->filter(fn ($id) => $matches($decision, $reviews->get($id)))->count();
        }
        if (filled($filters['decision'] ?? null)) {
            $query->whereIn('id', $ids->filter(fn ($id) => $matches($filters['decision'], $reviews->get($id)))->all() ?: [0]);
        }

        return [$query, $filters, $reviews, $counts];
    }

    public function show(Competition $competition, int $project, CompetitionTableManager $tables)
    {
        $item = DB::table($tables->table($competition, 'projects'))->where('id', $project)->where('status', 'reviewed')->first();
        abort_unless($item, 404);
        $item->data = json_decode($item->data ?: '{}', true) ?: [];
        $review = ProjectReview::with(['events.user', 'reviewer'])->where('competition_id', $competition->id)->where('project_id', $project)->first();
        $members = DB::table($tables->table($competition, 'members'))->where('project_id', $project)->orderBy('id')->get();
        $documents = DB::table($tables->table($competition, 'documents'))->where('project_id', $project)->orderBy('id')->get();
        $categories = $competition->categories()->pluck('name', 'id');
        $audience = $competition->audiences()->find($item->audience_id);
        $canEdit = self::canEdit($competition);
        $neighbors = DB::table($tables->table($competition, 'projects'))->where('status', 'reviewed')->orderByDesc('submitted_at')->orderByDesc('id')->pluck('id');
        $position = $neighbors->search($project);
        $previous = $position !== false && $position > 0 ? $neighbors[$position - 1] : null;
        $next = $position !== false ? $neighbors->get($position + 1) : null;

        return view('admin.competitions.reviews.show', compact('competition', 'item', 'review', 'members', 'documents', 'categories', 'audience', 'canEdit', 'previous', 'next'));
    }

    public function update(Request $request, Competition $competition, int $project, ProjectReviews $reviews)
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(array_keys(ProjectReview::DECISIONS))],
            'reason' => ['nullable', 'required_if:decision,supplement,invalid', 'string', 'max:5000'],
            'supplement_deadline' => ['nullable', 'required_if:decision,supplement', 'date', 'after:now'],
            'category_id' => ['nullable', 'integer'],
            'category_reason' => ['nullable', 'string', 'max:2000'],
            'skip_notify' => ['nullable', 'boolean'],
            'next' => ['nullable', 'integer'],
            'back' => ['nullable', 'boolean'],
        ], [
            'decision.required' => 'Vui lòng chọn kết quả thẩm định.',
            'reason.required_if' => 'Vui lòng ghi lý do / nội dung cần bổ sung.',
            'supplement_deadline.required_if' => 'Vui lòng chọn thời hạn bổ sung.',
            'supplement_deadline.after' => 'Thời hạn bổ sung phải sau thời điểm hiện tại.',
            'supplement_deadline.date' => 'Thời hạn bổ sung không hợp lệ.',
        ]);
        $reviews->decide($competition, $project, $data, $request->user());
        if (!empty($data['back'])) return back()->with('success', 'Đã lưu kết quả thẩm định.');
        $target = !empty($data['next']) ? route('admin.competitions.reviews.show', [$competition, $data['next']]) : route('admin.competitions.reviews.show', [$competition, $project]);

        return redirect($target)->with('success', 'Đã lưu kết quả thẩm định.');
    }

    /** Đổi vòng thi ngay trên danh sách thẩm định. */
    public function updateRound(Request $request, Competition $competition, int $project, CompetitionTableManager $tables)
    {
        $data = $request->validate(['current_round_id' => ['required', 'integer', Rule::exists($tables->table($competition, 'rounds'), 'id')]]);
        $query = DB::table($tables->table($competition, 'projects'))->where('id', $project)->where('status', 'reviewed');
        $item = (clone $query)->first();
        abort_unless($item, 404);
        $query->update(['current_round_id' => $data['current_round_id'], 'updated_at' => now()]);
        app(\App\Services\ProjectActivityLog::class)->recordRound($competition, $project, (int) $item->current_round_id, (int) $data['current_round_id']);

        return back()->with('success', 'Đã cập nhật vòng thi của dự án.');
    }

    public static function canEdit(Competition $competition): bool
    {
        $user = auth()->user();
        return $user && collect(['competition.reviews', 'submissions.projects.edit', 'submissions.rounds.manage'])
            ->contains(fn ($permission) => $user->hasCompetitionPermission($competition, $permission));
    }
}
