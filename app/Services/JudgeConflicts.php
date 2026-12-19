<?php

namespace App\Services;

use App\Http\Controllers\JudgePortalController;
use App\Models\{Competition, User};
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Support\Str;

/**
 * Dấu hiệu xung đột lợi ích giữa giám khảo và dự án được giao: cùng đơn vị công tác với đơn vị của dự án,
 * hoặc trùng họ tên người hướng dẫn / cán bộ nộp bài. Chỉ cảnh báo để Ban Tổ chức xác minh.
 */
class JudgeConflicts
{
    public function __construct(private CompetitionTableManager $tables) {}

    /** @return array<int, array<int, array{judge: string, reasons: string[]}>> [project_id][judge_id] */
    public function forCompetition(Competition $competition): array
    {
        $judgesTable = $this->tables->table($competition, 'judges');
        if (!Schema::hasTable($judgesTable)) return [];
        $pairs = collect(JudgePortalController::STAGES)->map(fn ($stage) => $this->tables->table($competition, $stage['table']))
            ->filter(fn ($table) => Schema::hasTable($table))
            ->flatMap(fn ($table) => DB::table($table)->get(['project_id', 'judge_id']))
            ->unique(fn ($pair) => $pair->project_id.'-'.$pair->judge_id);
        if ($pairs->isEmpty()) return [];

        $judges = DB::table($judgesTable)->get(['id', 'name', 'user_id'])->keyBy('id');
        $units = User::whereIn('id', $judges->pluck('user_id')->filter())->pluck('work_unit', 'id');
        $projects = DB::table($this->tables->table($competition, 'projects'))->whereIntegerInRaw('id', $pairs->pluck('project_id')->unique())->pluck('data', 'id')
            ->map(fn ($data) => $this->related(json_decode($data ?: '{}', true) ?: []));

        $found = [];
        foreach ($pairs as $pair) {
            $judge = $judges->get($pair->judge_id);
            if (!$judge || !$projects->has($pair->project_id)) continue;
            [$projectUnits, $people] = $projects[$pair->project_id];
            $unit = $units[$judge->user_id] ?? null;
            $reasons = array_values(array_filter([
                isset($projectUnits[$this->text($unit)]) ? 'cùng đơn vị '.trim($unit).' ('.$projectUnits[$this->text($unit)].')' : null,
                isset($people[$this->text($judge->name)]) ? 'trùng họ tên với '.$people[$this->text($judge->name)].' của dự án' : null,
            ]));
            if ($reasons) $found[(int) $pair->project_id][(int) $pair->judge_id] = ['judge' => $judge->name, 'reasons' => $reasons];
        }

        return $found;
    }

    /** @return array{0: array<string, string>, 1: array<string, string>} đơn vị và người liên quan, khóa đã chuẩn hóa => vai trò */
    private function related(array $data): array
    {
        $units = [
            [$data['institution']['name'] ?? null, 'đơn vị đăng ký dự thi'], [$data['province']['name'] ?? null, 'đơn vị cử dự án'],
            [$data['officer']['unit'] ?? null, 'đơn vị của cán bộ nộp bài'], [$data['leader']['school'] ?? null, 'trường của trưởng nhóm'],
        ];
        $people = [[$data['officer']['name'] ?? null, 'cán bộ nộp bài']];
        foreach ($data['mentors'] ?? [] as $mentor) {
            $units[] = [$mentor['unit'] ?? null, 'đơn vị của người hướng dẫn'];
            $people[] = [$mentor['name'] ?? null, 'người hướng dẫn'];
        }
        $index = function (array $items) {
            $result = [];
            foreach ($items as [$value, $label]) if (($key = $this->text($value)) !== '') $result[$key] ??= $label;

            return $result;
        };

        return [$index($units), $index($people)];
    }

    private function text(?string $value): string
    {
        return Str::of(Str::ascii((string) $value, 'vi'))->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->squish()->toString();
    }
}
