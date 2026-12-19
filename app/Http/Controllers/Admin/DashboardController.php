<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Banner, Competition, ContactMessage, GalleryItem, Honor, HonorIndividual, Media, Post, ProjectReview, Submitter, User};
use App\Services\CompetitionTableManager;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\{DB, Schema};

/**
 * Tổng quan toàn website: số liệu cuộc thi (chỉ các cuộc thi được cấp quyền), tin tức, liên hệ, nội dung và tài khoản
 * (mỗi khối hiện theo quyền tương ứng của người xem).
 */
class DashboardController extends Controller
{
    private const DAYS = 30;

    public function __invoke(Request $request, CompetitionTableManager $tables)
    {
        $user = $request->user();
        // Tài khoản được phân quyền hạn chế (không có quyền xem Tổng quan): vào /admin thì chuyển tới trang đầu tiên được phép.
        if (!$user->hasPermission('dashboard.view')) {
            return redirect()->route($user->adminHomeRoute());
        }
        $since = now()->startOfDay()->subDays(self::DAYS - 1);
        $competitions = Competition::visibleTo($user)->with('image')->latest()->get()
            ->filter(fn (Competition $competition) => $user->canOpenCompetitionSection($competition, 'statistics'))
            ->map(fn (Competition $competition) => $this->competitionStats($competition, $tables, $user, $since))
            ->values();

        $ready = $competitions->where('ready', true);
        $assignments = $competitions->sum('assignments');
        $finalAssignments = $competitions->sum('final_assignments');
        $summary = (object) [
            'competitions' => $competitions->count(),
            'active' => $competitions->filter(fn ($item) => $item->competition->is_active)->count(),
            'projects' => $competitions->sum('projects'),
            'submitted' => $competitions->sum('visible'),
            'drafts' => $competitions->sum('projects') - $competitions->sum('visible'),
            'week' => $competitions->sum('week'),
            'previous_week' => $competitions->sum('previous_week'),
            'reviewed' => $competitions->sum(fn ($item) => array_sum($item->reviews)),
            'reviews' => collect(array_keys(ProjectReview::DECISIONS))->mapWithKeys(fn ($key) => [$key => $competitions->sum(fn ($item) => $item->reviews[$key] ?? 0)])->all(),
            'valid' => $competitions->sum(fn ($item) => $item->reviews['valid'] ?? 0),
            'semifinal' => $competitions->sum('semifinal'),
            'final' => $competitions->sum('final'),
            'judges' => $competitions->sum('judges'),
            'assignments' => $assignments,
            'scored' => $competitions->sum('scored'),
            'progress' => $assignments ? round($competitions->sum('scored') / $assignments * 100) : 0,
            'final_assignments' => $finalAssignments,
            'final_scored' => $competitions->sum('final_scored'),
            'final_progress' => $finalAssignments ? round($competitions->sum('final_scored') / $finalAssignments * 100) : 0,
            'can_see_scores' => $competitions->contains('canSeeScores', true),
        ];
        $summary->pending_review = max(0, $summary->submitted - $summary->reviewed);

        // Hồ sơ nộp theo ngày (30 ngày gần nhất), cộng dồn các cuộc thi.
        $daily = collect(range(0, self::DAYS - 1))->map(function ($offset) use ($since, $ready) {
            $date = $since->copy()->addDays($offset);
            return (object) ['date' => $date, 'count' => $ready->sum(fn ($item) => $item->daily[$date->toDateString()] ?? 0)];
        });
        $categories = $ready->flatMap(fn ($item) => $item->categories)->groupBy('name')
            ->map(fn (Collection $rows, $name) => (object) ['name' => $name, 'count' => $rows->sum('count')])
            ->sortByDesc('count')->values();

        return view('admin.dashboard', [
            'competitions' => $competitions,
            'summary' => $summary,
            'daily' => $daily,
            'categories' => $categories,
            'news' => $user->hasPermission('news.view') ? $this->newsStats() : null,
            'contacts' => $user->hasPermission('contacts.manage') ? $this->contactStats() : null,
            'content' => $this->contentStats($user),
            'accounts' => $this->accountStats($user),
            'posts' => Post::count(),
            'media' => Media::count(),
        ]);
    }

    private function competitionStats(Competition $competition, CompetitionTableManager $tables, User $user, Carbon $since): object
    {
        $names = collect(['projects', 'rounds', 'judges', 'project_judge', 'scores'])->mapWithKeys(fn ($suffix) => [$suffix => $tables->table($competition, $suffix)]);
        $canSeeScores = $user->canOpenCompetitionSection($competition, 'scoring');
        $empty = (object) ['competition' => $competition, 'ready' => false, 'canSeeScores' => $canSeeScores, 'projects' => 0, 'visible' => 0, 'week' => 0, 'previous_week' => 0,
            'reviews' => [], 'semifinal' => 0, 'final' => 0, 'judges' => 0, 'assignments' => 0, 'scored' => 0, 'progress' => 0, 'final_assignments' => 0, 'final_scored' => 0,
            'average' => null, 'rounds' => 0, 'latest_project' => null, 'daily' => [], 'categories' => collect()];
        if (!$names->every(fn ($table) => Schema::hasTable($table))) return $empty;

        $projects = DB::table($names['projects']);
        $rounds = DB::table($names['rounds'])->pluck('id', 'name');
        $semifinalId = $rounds['Vòng bán kết'] ?? null;
        $finalId = $rounds['Vòng chung kết'] ?? null;
        $submitted = fn () => DB::table($names['projects'])->whereIn('status', ['submitted', 'reviewed']);

        // Tiến độ chấm: số lượt phân công (dự án × giám khảo) đã có điểm, theo từng vòng.
        // Bán kết tính cả dự án đã được duyệt vào Chung kết (vòng hiện tại đã chuyển sang Vòng chung kết).
        $semifinalRounds = array_values(array_filter([$semifinalId, $finalId]));
        $progress = function (string $assignTable, ?int $roundId) use ($competition, $tables, $names, $semifinalRounds) {
            $table = $tables->table($competition, $assignTable);
            if (!$roundId || !Schema::hasTable($table)) return [0, 0];
            $count = DB::table($table.' as assignment')->join($names['projects'].' as project', 'project.id', '=', 'assignment.project_id')
                ->when($assignTable === 'project_judge', fn ($query) => $query->whereIn('project.current_round_id', $semifinalRounds))
                ->count();
            $scored = DB::table($table.' as assignment')
                ->join($names['scores'].' as score', fn ($join) => $join->on('score.project_id', '=', 'assignment.project_id')->on('score.judge_id', '=', 'assignment.judge_id'))
                ->join($names['projects'].' as project', 'project.id', '=', 'assignment.project_id')
                ->where('score.round_id', $roundId)->whereNotNull('score.total_score')
                ->when($assignTable === 'project_judge', fn ($query) => $query->whereIn('project.current_round_id', $semifinalRounds))
                ->count();
            return [$count, $scored];
        };
        [$assignments, $scored] = $canSeeScores ? $progress('project_judge', $semifinalId) : [0, 0];
        [$finalAssignments, $finalScored] = $canSeeScores ? $progress('final_judge', $finalId) : [0, 0];

        $categoryNames = $competition->categories()->pluck('name', 'id');

        return (object) [
            'competition' => $competition,
            'ready' => true,
            'canSeeScores' => $canSeeScores,
            'projects' => (clone $projects)->count(),
            'visible' => $submitted()->count(),
            'week' => $submitted()->where('submitted_at', '>=', now()->subDays(7))->count(),
            'previous_week' => $submitted()->whereBetween('submitted_at', [now()->subDays(14), now()->subDays(7)])->count(),
            // Bỏ qua kết quả thẩm định còn lại của dự án đã xóa.
            'reviews' => ProjectReview::where('competition_id', $competition->id)->whereIn('project_id', $submitted()->select('id'))->whereNotNull('decision')->pluck('decision')->countBy()->all(),
            'semifinal' => $semifinalId ? DB::table($names['projects'])->where('current_round_id', $semifinalId)->count() : 0,
            'final' => $finalId ? DB::table($names['projects'])->where('current_round_id', $finalId)->count() : 0,
            'judges' => $canSeeScores ? DB::table($names['judges'])->where('is_active', true)->count() : 0,
            'assignments' => $assignments,
            'scored' => $scored,
            'progress' => $assignments ? min(100, round($scored / $assignments * 100)) : 0,
            'final_assignments' => $finalAssignments,
            'final_scored' => $finalScored,
            'average' => $canSeeScores && $semifinalId ? DB::table($names['scores'])->where('round_id', $semifinalId)->avg('total_score') : null,
            'rounds' => $rounds->count(),
            'latest_project' => $user->canOpenCompetitionSection($competition, 'projects') ? DB::table($names['projects'])->whereNotNull('submitted_at')->latest('submitted_at')->first(['id', 'title', 'submitted_at']) : null,
            'daily' => $submitted()->where('submitted_at', '>=', $since)->selectRaw('DATE(submitted_at) as day, COUNT(*) as total')->groupBy('day')->pluck('total', 'day')->map(fn ($total) => (int) $total)->all(),
            'categories' => $submitted()->selectRaw('category_id, COUNT(*) as total')->groupBy('category_id')->get()
                ->map(fn ($row) => (object) ['name' => $categoryNames[$row->category_id] ?? 'Chưa chọn lĩnh vực', 'count' => (int) $row->total]),
        ];
    }

    private function newsStats(): object
    {
        $now = now();
        return (object) [
            'visible' => Post::published()->count(),
            'scheduled' => Post::where('status', 'published')->where('published_at', '>', $now)->count(),
            'drafts' => Post::where('status', 'draft')->count(),
            'expired' => Post::where('status', 'published')->whereNotNull('expires_at')->where('expires_at', '<=', $now)->count(),
            'views' => (int) Post::sum('views'),
            'month' => Post::published()->where('published_at', '>=', $now->copy()->subDays(30))->count(),
            'top' => Post::published()->orderByDesc('views')->take(5)->get(['id', 'title', 'slug', 'views', 'published_at']),
            'latest' => Post::with('author:id,name')->latest('updated_at')->take(5)->get(['id', 'title', 'status', 'published_at', 'expires_at', 'updated_at', 'user_id']),
        ];
    }

    private function contactStats(): object
    {
        $counts = ContactMessage::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        return (object) [
            'new' => (int) ($counts['new'] ?? 0),
            'read' => (int) ($counts['read'] ?? 0),
            'replied' => (int) ($counts['replied'] ?? 0),
            'week' => ContactMessage::where('created_at', '>=', now()->subDays(7))->count(),
            'latest' => ContactMessage::where('status', 'new')->latest()->take(4)->get(['id', 'name', 'subject', 'title', 'created_at']),
        ];
    }

    /** @return list<array{icon:string,label:string,value:int,note:?string,url:?string}> */
    private function contentStats(User $user): array
    {
        $items = [];
        if (collect(['media.manage', 'news.create', 'news.edit', 'honors.manage', 'videos.manage'])->contains(fn ($p) => $user->hasPermission($p))) {
            $items[] = ['icon' => 'fa-regular fa-images', 'label' => 'Tệp thư viện', 'value' => Media::count(), 'note' => $this->bytes((int) Media::sum('size')), 'url' => $user->hasPermission('media.manage') ? route('admin.media.index') : null];
        }
        if ($user->hasPermission('gallery.view') || $user->hasPermission('gallery.manage')) {
            $items[] = ['icon' => 'fa-solid fa-photo-film', 'label' => 'Ảnh hoạt động', 'value' => GalleryItem::count(), 'note' => GalleryItem::where('is_active', true)->count().' đang hiện', 'url' => null];
        }
        if ($user->hasPermission('honors.content') || $user->hasPermission('honors.manage')) {
            $items[] = ['icon' => 'fa-solid fa-medal', 'label' => 'Vinh danh', 'value' => Honor::count() + HonorIndividual::count(), 'note' => Honor::count().' tập thể · '.HonorIndividual::count().' cá nhân', 'url' => null];
        }
        if ($user->hasPermission('banners.manage')) {
            $items[] = ['icon' => 'fa-solid fa-panorama', 'label' => 'Banner', 'value' => Banner::count(), 'note' => Banner::where('is_active', true)->count().' đang hiện', 'url' => null];
        }
        return $items;
    }

    private function accountStats(User $user): array
    {
        $items = [];
        if ($user->hasPermission('accounts.users.manage')) $items[] = ['label' => 'Quản trị viên', 'value' => User::where(fn ($q) => $q->where('is_admin', true)->orWhereHas('roles'))->count(), 'icon' => 'fa-solid fa-user-shield'];
        if ($user->hasPermission('accounts.judges.manage')) $items[] = ['label' => 'Cán bộ chấm thi', 'value' => User::where('is_judge', true)->count(), 'icon' => 'fa-solid fa-user-check'];
        if ($user->hasPermission('accounts.submitters.manage')) $items[] = ['label' => 'Cán bộ nộp bài', 'value' => Submitter::count(), 'icon' => 'fa-solid fa-user-pen'];
        return $items;
    }

    private function bytes(int $bytes): string
    {
        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($bytes < 1024 || $unit === 'GB') return number_format($bytes, $unit === 'B' ? 0 : 1, ',', '.').' '.$unit;
            $bytes /= 1024;
        }
        return '';
    }
}
