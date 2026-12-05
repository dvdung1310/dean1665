<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Services\CompetitionTableManager;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompetitionStatisticsController extends Controller
{
    private const STATUSES = [
        'draft' => 'Nháp',
        'submitted' => 'Nộp chính thức',
        'reviewed' => 'Thẩm định',
        'hidden' => 'Ẩn (cũ)',
    ];

    public function __invoke(Request $request, Competition $competition, CompetitionTableManager $tables): View
    {
        $projectsTable = $tables->table($competition, 'projects');
        $roundsTable = $tables->table($competition, 'rounds');
        $scoresTable = $tables->table($competition, 'scores');
        $categories = $competition->categories()->pluck('name', 'id');
        $audiences = $competition->audiences()->pluck('name', 'id');
        $rounds = Schema::hasTable($roundsTable)
            ? DB::table($roundsTable)->orderBy('sort_order')->orderBy('id')->pluck('name', 'id')
            : collect();
        $statuses = self::STATUSES;

        $filters = array_filter($request->validate([
            'current_round_id' => ['nullable', 'integer', Rule::in($rounds->keys()->all())],
            'category_id' => ['nullable', 'integer', Rule::in($categories->keys()->all())],
            'audience_id' => ['nullable', 'integer', Rule::in($audiences->keys()->all())],
            'status' => ['nullable', Rule::in(array_keys($statuses))],
            'period' => ['nullable', 'integer', Rule::in([7, 30, 90])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]), fn ($value) => filled($value));

        if (isset($filters['from']) || isset($filters['to'])) {
            unset($filters['period']);
        }
        $from = isset($filters['from']) ? CarbonImmutable::parse($filters['from']) : null;
        $to = isset($filters['to']) ? CarbonImmutable::parse($filters['to']) : null;
        if (isset($filters['period'])) {
            $to = CarbonImmutable::today();
            $from = $to->subDays((int) $filters['period'] - 1);
        }

        $ready = Schema::hasTable($projectsTable);
        $projects = DB::table($projectsTable);
        foreach (['current_round_id', 'category_id', 'audience_id', 'status'] as $column) {
            if (isset($filters[$column])) {
                $projects->where($column, $filters[$column]);
            }
        }
        if ($from) {
            $projects->where('submitted_at', '>=', $from);
        }
        if ($to) {
            $projects->where('submitted_at', '<', $to->addDay());
        }

        $statusCounts = $ready
            ? (clone $projects)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status')
            : collect();
        $total = (int) $statusCounts->sum();
        $byCategory = $total ? $this->breakdown($projects, 'category_id', $categories, 'Chưa phân loại') : collect();
        $byRound = $total ? $this->breakdown($projects, 'current_round_id', $rounds, 'Chưa xếp vòng') : collect();
        $timeline = $total ? $this->timeline($projects, $from, $to) : collect();

        $scored = null;
        if ($request->user()->canOpenCompetitionSection($competition, 'scoring')) {
            $scored = $total && Schema::hasTable($scoresTable)
                ? (clone $projects)->whereExists(function (Builder $scores) use ($scoresTable, $projectsTable, $filters) {
                    $scores->selectRaw('1')->from($scoresTable)
                        ->whereColumn('project_id', $projectsTable.'.id')
                        ->whereNotNull('total_score')
                        ->when(isset($filters['current_round_id']), fn (Builder $query) => $query->where('round_id', $filters['current_round_id']));
                })->count()
                : 0;
        }

        return view('admin.competitions.statistics', compact(
            'competition', 'filters', 'categories', 'audiences', 'rounds', 'statuses', 'statusCounts',
            'from', 'to', 'ready', 'total', 'byCategory', 'byRound', 'timeline', 'scored'
        ));
    }

    private function breakdown(Builder $projects, string $column, Collection $labels, string $unassigned): Collection
    {
        $counts = (clone $projects)->select($column)->selectRaw('COUNT(*) AS total')->groupBy($column)->pluck('total', $column);
        $rows = collect();
        $unassignedCount = 0;
        foreach ($counts as $id => $count) {
            if (isset($labels[$id])) {
                $rows->push(['id' => $id, 'label' => $labels[$id], 'count' => (int) $count]);
            } else {
                $unassignedCount += (int) $count;
            }
        }
        if ($unassignedCount) {
            $rows->push(['id' => null, 'label' => $unassigned, 'count' => $unassignedCount]);
        }

        return $rows->sortByDesc('count')->values();
    }

    private function timeline(Builder $projects, ?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        $daily = (clone $projects)->whereNotNull('submitted_at')
            ->selectRaw('DATE(submitted_at) AS day, COUNT(*) AS total')
            ->groupByRaw('DATE(submitted_at)')->orderBy('day')->pluck('total', 'day');
        if ($daily->isEmpty()) {
            return collect();
        }

        $start = $from ?? CarbonImmutable::parse($daily->keys()->first());
        $end = $to ?? CarbonImmutable::parse($daily->keys()->last());
        $days = (int) $start->diffInDays($end) + 1;
        $step = (int) ceil($days / 12);
        $buckets = $daily->reduce(function (array $counts, $count, $day) use ($start, $step) {
            $bucket = intdiv((int) $start->diffInDays(CarbonImmutable::parse($day)), $step);
            $counts[$bucket] = ($counts[$bucket] ?? 0) + (int) $count;

            return $counts;
        }, []);

        return collect(range(0, (int) ceil($days / $step) - 1))->map(function ($index) use ($buckets, $start, $days, $step) {
            $first = $start->addDays($index * $step);
            $last = $start->addDays(min($days - 1, ($index + 1) * $step - 1));

            return [
                'label' => $first->format('d/m'),
                'range' => $first->isSameDay($last) ? $first->format('d/m/Y') : $first->format('d/m/Y').' – '.$last->format('d/m/Y'),
                'count' => $buckets[$index] ?? 0,
            ];
        });
    }
}
