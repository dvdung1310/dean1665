<?php

namespace App\Services;

use App\Models\Competition;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Support\Str;

/**
 * Thành viên (kể cả trưởng nhóm) xuất hiện ở nhiều dự án trong cùng cuộc thi:
 * trùng họ tên và ngày sinh, cùng trường (hoặc một bên chưa ghi trường). Chỉ gắn cờ để ban tổ chức tự kiểm tra.
 */
class DuplicateMembers
{
    public function __construct(private CompetitionTableManager $tables) {}

    /**
     * @return Collection<int, Collection> project id => list of
     *   ['name', 'birth_date', 'school', 'role', 'others' => [['project_id', 'code', 'title', 'status', 'school', 'role']]]
     */
    public function forCompetition(Competition $competition): Collection
    {
        $projects = $this->tables->table($competition, 'projects');
        $members = $this->tables->table($competition, 'members');
        if (!Schema::hasTable($projects) || !Schema::hasTable($members)) return collect();

        $people = DB::table($members.' as m')->join($projects.' as p', 'p.id', '=', 'm.project_id')
            ->where('p.status', '!=', 'hidden')
            ->get(['m.project_id', 'm.name', 'm.role', 'm.data', 'p.code', 'p.title', 'p.status'])
            ->map(function ($row) {
                $data = json_decode($row->data ?: '{}', true) ?: [];
                $birth = $this->date($data['birth_date'] ?? null);
                $name = $this->text($row->name);
                if (!$birth || $name === '') return null;
                $school = trim((string) ($data['school'] ?? ''));

                return (object) [
                    'key' => $name.'|'.$birth, 'school_key' => $this->school($school),
                    'project_id' => (int) $row->project_id, 'code' => $row->code, 'title' => $row->title, 'status' => $row->status,
                    'name' => trim($row->name), 'birth_date' => $birth, 'school' => $school, 'role' => $row->role,
                ];
            })->filter();

        $found = [];
        foreach ($people->groupBy('key') as $group) {
            if ($group->pluck('project_id')->unique()->count() < 2) continue;
            foreach ($group as $person) {
                $others = $group->filter(fn ($other) => $other->project_id !== $person->project_id
                    && ($other->school_key === '' || $person->school_key === '' || $other->school_key === $person->school_key));
                if ($others->isEmpty()) continue;
                $found[$person->project_id][] = [
                    'name' => $person->name, 'birth_date' => $person->birth_date, 'school' => $person->school, 'role' => $person->role,
                    'others' => $others->unique('project_id')->map(fn ($other) => [
                        'project_id' => $other->project_id, 'code' => $other->code, 'title' => $other->title,
                        'status' => $other->status, 'school' => $other->school, 'role' => $other->role,
                    ])->values()->all(),
                ];
            }
        }

        return collect($found)->map(fn ($list) => collect($list));
    }

    private function text(?string $value): string
    {
        return Str::of(Str::ascii((string) $value, 'vi'))->lower()->squish()->toString();
    }

    /** "Trường THPT ABC", "THPT ABC" and "thpt  abc" are the same school. */
    private function school(string $value): string
    {
        return preg_replace('/^truong\s+/', '', $this->text($value));
    }

    private function date(?string $value): ?string
    {
        if (blank($value)) return null;
        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
