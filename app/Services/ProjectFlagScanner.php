<?php

namespace App\Services;

use App\Models\{Competition, ProjectFlag, ProjectFlagEvent};
use App\Support\MinorConfirmation;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\{DB, Schema, Storage};
use Illuminate\Support\Str;

/**
 * Quét dữ liệu có sẵn để gắn cờ cho ban tổ chức kiểm tra. Hệ thống chỉ gắn cờ, không tự kết luận hay loại dự án.
 * Cờ đã có được cập nhật, không bao giờ bị xóa: cờ hết dấu hiệu được đánh dấu "không còn phát hiện",
 * cờ đã xử lý chỉ mở lại khi dữ liệu phát hiện thay đổi.
 */
class ProjectFlagScanner
{
    public const PAGE_LIMIT = 10;
    public const SCORE_GAP = 20;
    public const AUTO_CLEARED = 'Dữ liệu đã được sửa, hệ thống tự gỡ cờ.';

    public function __construct(private CompetitionTableManager $tables, private DuplicateMembers $duplicates, private JudgeConflicts $conflicts) {}

    public function sync(Competition $competition): void
    {
        $projectsTable = $this->tables->table($competition, 'projects');
        if (!Schema::hasTable($projectsTable)) return;
        $projects = DB::table($projectsTable)->where('status', '!=', 'hidden')
            ->get(['id', 'code', 'title', 'status', 'submitted_by', 'data'])
            ->each(fn ($project) => $project->data = json_decode($project->data ?: '{}', true) ?: [])
            ->keyBy('id');

        $found = [];
        foreach ([
            $this->duplicateMembers($competition),
            $this->twoOfficers($competition, $projects),
            $this->competedBefore($competition, $projects),
            $this->pageLimit($competition, $projects),
            $this->minorConfirmation($competition, $projects),
            $this->judgeConflicts($competition, $projects),
            $this->scoreGaps($competition, $projects),
        ] as $list) {
            foreach ($list as $flag) $found[$flag['project_id'].'|'.$flag['type']] = $flag;
        }

        $now = now();
        $existing = ProjectFlag::where('competition_id', $competition->id)->where('auto', true)->get()
            ->keyBy(fn ($flag) => $flag->project_id.'|'.$flag->type);

        DB::transaction(function () use ($found, $existing, $competition, $now) {
            foreach ($found as $key => $item) {
                $details = ['lines' => $item['lines'], 'links' => $item['links']];
                $hash = hash('sha256', json_encode([$item['reason'], $details], JSON_UNESCAPED_UNICODE));
                $flag = $existing->get($key);
                if (!$flag) {
                    $flag = ProjectFlag::create([
                        'competition_id' => $competition->id, 'project_id' => $item['project_id'], 'type' => $item['type'],
                        'signature' => 'auto', 'reason' => $item['reason'], 'details' => $details, 'details_hash' => $hash,
                        'status' => 'open', 'auto' => true, 'still_detected' => true, 'detected_at' => $now, 'last_detected_at' => $now,
                    ]);
                    $this->event($flag, null, 'open', 'Hệ thống tự gắn cờ.');
                    continue;
                }
                $changes = ['reason' => $item['reason'], 'details' => $details, 'details_hash' => $hash, 'last_detected_at' => $now];
                if (!$flag->still_detected) {
                    $changes['still_detected'] = true;
                    if ($flag->isResolved()) {
                        $this->event($flag, $flag->status, 'open', 'Hệ thống phát hiện lại dấu hiệu này, cờ được mở lại để xác minh.');
                        $changes += ['status' => 'open', 'resolved_by' => null, 'resolved_at' => null];
                    } else {
                        $this->event($flag, $flag->status, $flag->status, 'Hệ thống phát hiện lại dấu hiệu này.');
                    }
                } elseif ($flag->isResolved() && $flag->details_hash !== $hash) {
                    $this->event($flag, $flag->status, 'open', 'Dữ liệu phát hiện thay đổi so với lần xử lý trước, cờ được mở lại để xác minh.');
                    $changes += ['status' => 'open', 'resolved_by' => null, 'resolved_at' => null];
                }
                $flag->update($changes);
            }
            // Dữ liệu đã được sửa: hệ thống tự gỡ cờ (lịch sử vẫn lưu, cờ mở lại nếu dấu hiệu xuất hiện lại).
            foreach ($existing as $key => $flag) {
                if (isset($found[$key]) || (!$flag->still_detected && $flag->isResolved())) continue;
                $changes = ['still_detected' => false];
                if (!$flag->isResolved()) {
                    $changes += ['status' => 'cleared', 'resolved_by' => null, 'resolved_at' => $now, 'note' => self::AUTO_CLEARED];
                    $this->event($flag, $flag->status, 'cleared', self::AUTO_CLEARED);
                } else {
                    $this->event($flag, $flag->status, $flag->status, 'Dữ liệu đã được sửa, hệ thống không còn phát hiện dấu hiệu này.');
                }
                $flag->update($changes);
            }
        });
    }

    public function event(ProjectFlag $flag, ?string $from, string $to, ?string $note, ?int $userId = null): void
    {
        ProjectFlagEvent::create(['project_flag_id' => $flag->id, 'from_status' => $from, 'to_status' => $to, 'note' => $note, 'user_id' => $userId]);
    }

    private function duplicateMembers(Competition $competition): array
    {
        $flags = [];
        foreach ($this->duplicates->forCompetition($competition) as $projectId => $people) {
            $lines = [];
            $links = [];
            foreach ($people as $person) {
                $lines[] = $person['name'].' ('.($person['role'] === 'leader' ? 'trưởng nhóm' : 'thành viên').', '
                    .Carbon::parse($person['birth_date'])->format('d/m/Y').', '.($person['school'] ?: 'chưa ghi trường').')';
                foreach ($person['others'] as $other) {
                    $links[$other['project_id']] ??= $this->link($competition, $other['project_id'], $other['code'], $other['title'], []);
                    $links[$other['project_id']]['note'][] = $person['name'].' — '.($other['role'] === 'leader' ? 'trưởng nhóm' : 'thành viên')
                        .($other['school'] ? ', '.$other['school'] : '');
                }
            }
            $flags[] = $this->flag($projectId, 'duplicate_member',
                'Có '.count($lines).' thành viên trùng họ tên, ngày sinh và trường với dự án khác.', $lines, $links);
        }

        return $flags;
    }

    private function twoOfficers(Competition $competition, Collection $projects): array
    {
        $flags = [];
        $groups = $projects->filter(fn ($p) => $this->text($p->title) !== '')->groupBy(fn ($p) => $this->text($p->title));
        foreach ($groups as $group) {
            if ($group->pluck('submitted_by')->filter()->unique()->count() < 2) continue;
            foreach ($group as $project) {
                $others = $group->filter(fn ($other) => $other->id !== $project->id && $other->submitted_by !== $project->submitted_by);
                if ($others->isEmpty()) continue;
                $links = $others->map(fn ($other) => $this->link($competition, $other->id, $other->code, $other->title,
                    ['Đầu mối: '.($other->data['officer']['name'] ?? '—').(filled($other->data['officer']['unit'] ?? null) ? ' — '.$other->data['officer']['unit'] : '')]))->values()->all();
                $flags[] = $this->flag($project->id, 'two_officers',
                    'Trùng tên dự án với '.count($links).' dự án do cán bộ nộp bài khác gửi.',
                    ['Đầu mối của dự án này: '.($project->data['officer']['name'] ?? '—')], $links);
            }
        }

        return $flags;
    }

    private function competedBefore(Competition $competition, Collection $projects): array
    {
        $elsewhere = [];
        foreach (Competition::whereKeyNot($competition->id)->get() as $other) {
            $table = $this->tables->table($other, 'projects');
            if (!Schema::hasTable($table)) continue;
            foreach (DB::table($table)->where('status', '!=', 'hidden')->get(['id', 'code', 'title']) as $row) {
                $key = $this->text($row->title);
                if ($key !== '') $elsewhere[$key][] = $this->link($other, $row->id, $row->code, $row->title, ['Cuộc thi: '.$other->name]);
            }
        }

        $flags = [];
        foreach ($projects as $project) {
            $history = trim((string) ($project->data['additional_info']['competition_history'] ?? ''));
            $links = $elsewhere[$this->text($project->title)] ?? [];
            if ($history === '' && !$links) continue;
            $lines = [];
            if ($history !== '') $lines[] = 'Đã kê khai: '.Str::limit($history, 500);
            $newDevelopment = trim((string) ($project->data['additional_info']['new_development'] ?? ''));
            if ($history !== '') $lines[] = 'Phần phát triển mới: '.($newDevelopment !== '' ? Str::limit($newDevelopment, 500) : 'chưa kê khai');
            $reason = $history !== '' && $links ? 'Đã kê khai từng dự thi/đạt giải và trùng tên với dự án ở cuộc thi khác.'
                : ($history !== '' ? 'Dự án kê khai đã dự thi hoặc đạt giải tại cuộc thi khác.' : 'Chưa kê khai nhưng trùng tên với dự án ở cuộc thi khác (nghi trùng).');
            $flags[] = $this->flag($project->id, 'competed_before', $reason, $lines, $links);
        }

        return $flags;
    }

    private function pageLimit(Competition $competition, Collection $projects): array
    {
        $flags = [];
        $documents = $this->tables->table($competition, 'documents');
        foreach ($projects as $project) {
            $pages = (int) ($project->data['explanation_content_pages'] ?? 0);
            if ($project->status === 'draft' || $pages <= self::PAGE_LIMIT) continue;
            $lines = ['Số trang nội dung đơn vị khai báo: '.$pages.' (giới hạn '.self::PAGE_LIMIT.' trang, không tính bìa và minh chứng).'];
            $file = Schema::hasTable($documents) ? DB::table($documents)->where('project_id', $project->id)
                ->where('name', 'like', \App\Support\SubmissionFiles::prefix('explanation').'%')->latest('id')->first() : null;
            $total = $file ? $this->pdfPages($file->disk, $file->path) : null;
            $lines[] = $total ? 'Tổng số trang tệp thuyết minh: '.$total.' (gồm cả bìa, minh chứng — chỉ để tham khảo).'
                : 'Không xác định được tổng số trang tệp PDF; Ban Tổ chức kiểm tra trực tiếp.';
            $flags[] = $this->flag($project->id, 'page_limit', 'Khai báo '.$pages.' trang nội dung thuyết minh, vượt giới hạn '.self::PAGE_LIMIT.' trang.', $lines, []);
        }

        return $flags;
    }

    private function minorConfirmation(Competition $competition, Collection $projects): array
    {
        $members = $this->tables->table($competition, 'members');
        if (!Schema::hasTable($members)) return [];
        $people = DB::table($members)->whereIn('project_id', $projects->keys())->get(['project_id', 'name', 'data'])->groupBy('project_id');
        $flags = [];
        foreach ($projects as $project) {
            if ($project->status === 'draft' || !empty($project->data[MinorConfirmation::FIELD])) continue;
            $minors = collect($people->get($project->id, []))->filter(function ($member) {
                $data = json_decode($member->data ?: '{}', true) ?: [];
                return MinorConfirmation::isMinor($data['birth_date'] ?? null);
            });
            if ($minors->isEmpty()) continue;
            $lines = $minors->map(function ($member) {
                $birth = (json_decode($member->data ?: '{}', true) ?: [])['birth_date'] ?? null;
                return $member->name.' — sinh ngày '.Carbon::parse($birth)->format('d/m/Y');
            })->values()->all();
            $flags[] = $this->flag($project->id, 'minor_confirmation',
                'Đội thi có '.count($lines).' thành viên chưa đủ 18 tuổi nhưng chưa có xác nhận điện tử của đơn vị.', $lines, []);
        }

        return $flags;
    }

    private function judgeConflicts(Competition $competition, Collection $projects): array
    {
        $flags = [];
        foreach ($this->conflicts->forCompetition($competition) as $projectId => $judges) {
            if (!$projects->has($projectId)) continue;
            $lines = collect($judges)->map(fn ($item) => $item['judge'].': '.implode('; ', $item['reasons']))->values()->all();
            $flags[] = $this->flag($projectId, 'judge_conflict', 'Có '.count($lines).' giám khảo được phân công có dấu hiệu liên quan đến dự án.', $lines, []);
        }

        return $flags;
    }

    /** Chỉ nêu mức chênh, không nêu điểm từng giám khảo vì người xem cờ có thể không có quyền xem điểm. */
    private function scoreGaps(Competition $competition, Collection $projects): array
    {
        $scores = $this->tables->table($competition, 'scores');
        if (!Schema::hasTable($scores)) return [];
        $rounds = DB::table($this->tables->table($competition, 'rounds'))->pluck('name', 'id');
        $flags = [];
        $gaps = DB::table($scores)->whereNotNull('total_score')->groupBy('project_id', 'round_id')->orderBy('round_id')
            ->havingRaw('MAX(total_score) - MIN(total_score) >= ?', [self::SCORE_GAP])
            ->selectRaw('project_id, round_id, COUNT(*) AS judges, MAX(total_score) - MIN(total_score) AS gap')->get()->groupBy('project_id');
        foreach ($gaps as $projectId => $items) {
            if (!$projects->has($projectId)) continue;
            $lines = $items->map(fn ($item) => ($rounds[$item->round_id] ?? 'Vòng thi').': chênh '.number_format((float) $item->gap, 2, ',', '.').' điểm giữa '.$item->judges.' giám khảo.')->all();
            $flags[] = $this->flag($projectId, 'score_gap', 'Điểm các giám khảo chênh lệch từ '.self::SCORE_GAP.' điểm trở lên.', $lines, []);
        }

        return $flags;
    }

    private function flag(int $projectId, string $type, string $reason, array $lines, array $links): array
    {
        return ['project_id' => $projectId, 'type' => $type, 'reason' => $reason, 'lines' => array_values($lines), 'links' => array_values($links)];
    }

    private function link(Competition $competition, int $projectId, ?string $code, ?string $title, array $note): array
    {
        return ['competition_id' => $competition->id, 'project_id' => $projectId, 'code' => $code, 'title' => $title, 'note' => $note];
    }

    private function text(?string $value): string
    {
        return Str::of(Str::ascii((string) $value, 'vi'))->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->squish()->toString();
    }

    /** Đếm trang PDF theo cấu trúc tệp; trả null khi không xác định được (ví dụ PDF nén đối tượng). */
    private function pdfPages(?string $disk, ?string $path): ?int
    {
        try {
            $storage = Storage::disk($disk ?: 'public');
            if (!$path || !$storage->exists($path)) return null;
            $count = preg_match_all('/\/Type\s*\/Page(?![a-zA-Z])/', (string) $storage->get($path));

            return $count ?: null;
        } catch (\Throwable) {
            return null;
        }
    }
}
