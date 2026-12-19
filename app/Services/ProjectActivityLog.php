<?php

namespace App\Services;

use App\Models\{Competition, SystemLog};
use Illuminate\Support\Facades\{Auth, DB};

/**
 * Ghi nhật ký hệ thống cho thao tác sửa, xóa, đổi trạng thái dự án.
 * Thông tin dự án được "chụp" trước và sau thao tác để lưu đúng các trường đã thay đổi.
 */
class ProjectActivityLog
{
    public const STATUSES = ['draft' => 'Nháp', 'submitted' => 'Nộp chính thức', 'reviewed' => 'Thẩm định'];
    private const MAX_VALUE = 3000;

    public function __construct(private CompetitionTableManager $tables) {}

    /** Thông tin chính của dự án dạng [nhãn => giá trị chữ]; null nếu không còn dự án. */
    public function snapshot(Competition $competition, int $projectId): ?array
    {
        $project = DB::table($this->tables->table($competition, 'projects'))->where('id', $projectId)->first();
        if (!$project) return null;
        $data = json_decode($project->data ?: '{}', true) ?: [];
        $line = fn (...$parts) => implode(' · ', array_filter(array_map(fn ($value) => is_scalar($value) ? trim((string) $value) : '', $parts), 'strlen'));
        $members = DB::table($this->tables->table($competition, 'members'))->where('project_id', $projectId)->orderBy('id')->get();
        $leader = $data['leader'] ?? [];
        $officer = $data['officer'] ?? [];

        return [
            '_code' => $project->code, '_title' => $project->title,
            'Tên dự án' => $project->title,
            'Trạng thái' => self::STATUSES[$project->status] ?? (string) $project->status,
            'Lĩnh vực' => $project->category_id ? (string) $competition->categories()->whereKey($project->category_id)->value('name') : '',
            'Đối tượng' => $project->audience_id ? (string) $competition->audiences()->whereKey($project->audience_id)->value('name') : '',
            'Vòng thi' => $project->current_round_id ? (string) DB::table($this->tables->table($competition, 'rounds'))->where('id', $project->current_round_id)->value('name') : '',
            'Trường / đơn vị' => (string) ($data['institution']['name'] ?? ''),
            'Tỉnh thành' => (string) ($data['province']['name'] ?? ''),
            'Cán bộ phụ trách' => $line($officer['name'] ?? null, $officer['position'] ?? null, $officer['unit'] ?? null, $officer['phone'] ?? null, $officer['email'] ?? null),
            'Trưởng nhóm' => $line($leader['name'] ?? null, $leader['school'] ?? null, $leader['class'] ?? null, $leader['birth_date'] ?? null, $leader['phone'] ?? null, $leader['email'] ?? null, $leader['task'] ?? null),
            'Thành viên' => $members->where('role', '!=', 'leader')->map(function ($member) use ($line) {
                $info = json_decode($member->data ?: '{}', true) ?: [];

                return $line($member->name, $info['school'] ?? null, $info['class'] ?? null, $info['birth_date'] ?? null, $member->phone, $member->email, $info['task'] ?? null);
            })->implode("\n"),
            'Giảng viên hướng dẫn' => collect($data['mentors'] ?? [])->map(fn ($mentor) => $line($mentor['name'] ?? null, $mentor['unit'] ?? null, $mentor['role'] ?? null, $mentor['phone'] ?? null, $mentor['email'] ?? null))->implode("\n"),
            'Ý tưởng' => (string) ($data['idea'] ?? ''),
            'Mô tả' => (string) ($data['description'] ?? ''),
            'Sử dụng AI' => (string) ($data['additional_info']['ai_usage'] ?? ''),
            'Lịch sử dự thi' => (string) ($data['additional_info']['competition_history'] ?? ''),
            'Phần phát triển mới' => (string) ($data['additional_info']['new_development'] ?? ''),
            'Số trang thuyết minh' => (string) ($data['explanation_content_pages'] ?? ''),
            'Ảnh đội' => is_string($data['team_image'] ?? null) ? basename($data['team_image']) : '',
            'Ảnh dự án' => collect((array) ($data['project_images'] ?? []))->filter(fn ($path) => is_string($path))->map(fn ($path) => basename($path))->implode("\n"),
            'Tệp đính kèm' => DB::table($this->tables->table($competition, 'documents'))->where('project_id', $projectId)->orderBy('id')->pluck('name')->implode("\n"),
        ];
    }

    /** Các trường khác nhau giữa hai ảnh chụp: [nhãn => [trước, sau]]. */
    public function diff(?array $before, ?array $after): array
    {
        $changes = [];
        foreach (array_unique(array_merge(array_keys($before ?? []), array_keys($after ?? []))) as $label) {
            if (str_starts_with($label, '_')) continue;
            $old = (string) ($before[$label] ?? '');
            $new = (string) ($after[$label] ?? '');
            if ($old !== $new) $changes[$label] = [$old, $new];
        }

        return $changes;
    }

    /** Ghi thao tác sửa: so ảnh chụp trước với hiện tại, chỉ ghi khi có thay đổi. */
    public function recordEdit(Competition $competition, int $projectId, ?array $before, string $summary = 'Sửa thông tin dự án', ?string $actor = null): ?SystemLog
    {
        $after = $this->snapshot($competition, $projectId);
        $changes = $this->diff($before, $after);
        if (!$changes) return null;

        return $this->record($competition, $projectId, 'updated', $summary, $changes, null, $after ?? $before, $actor);
    }

    /** Ghi thao tác xóa: lưu lại toàn bộ thông tin dự án trước khi xóa. */
    public function recordDelete(Competition $competition, int $projectId, ?array $before, ?string $actor = null): SystemLog
    {
        $changes = collect($before ?? [])->reject(fn ($value, $label) => str_starts_with($label, '_') || $value === '')->map(fn ($value) => [$value, ''])->all();

        return $this->record($competition, $projectId, 'deleted', 'Xóa dự án', $changes, null, $before, $actor);
    }

    /** Ghi thao tác đổi vòng thi (bỏ qua nếu vòng không đổi). */
    public function recordRound(Competition $competition, int $projectId, int $from, int $to, ?string $note = null): ?SystemLog
    {
        if ($from === $to) return null;
        $names = DB::table($this->tables->table($competition, 'rounds'))->whereIn('id', [$from, $to])->pluck('name', 'id');

        return $this->record($competition, $projectId, 'round', 'Đổi vòng thi: '.($names[$to] ?? 'Chưa xếp vòng'),
            ['Vòng thi' => [$names[$from] ?? '', $names[$to] ?? '']], $note);
    }

    /**
     * @param array<string, array{0: ?string, 1: ?string}> $changes [nhãn => [trước, sau]]
     * @param string|null $actor 'admin' | 'submitter'; mặc định: tài khoản quản trị đang đăng nhập, nếu không có thì người nộp hồ sơ.
     */
    public function record(Competition $competition, int $projectId, string $action, string $summary, array $changes = [], ?string $note = null, ?array $snapshot = null, ?string $actor = null): SystemLog
    {
        if (!$snapshot) {
            $project = DB::table($this->tables->table($competition, 'projects'))->where('id', $projectId)->first(['code', 'title']);
            $snapshot = ['_code' => $project?->code, '_title' => $project?->title];
        }
        $user = $actor === 'submitter' ? null : Auth::guard('web')->user();
        $submitter = $user ? null : Auth::guard('submitter')->user();
        $clip = fn ($value) => $value === null ? null : mb_strimwidth((string) $value, 0, self::MAX_VALUE, '…');

        return SystemLog::create([
            'user_id' => $user?->id, 'submitter_id' => $submitter?->id,
            'actor_name' => $user?->name ?? $submitter?->name ?? $submitter?->email ?? 'Hệ thống',
            'actor_type' => $user ? 'admin' : ($submitter ? 'submitter' : 'admin'),
            'competition_id' => $competition->id, 'project_id' => $projectId,
            'project_code' => $snapshot['_code'] ?? null, 'project_title' => mb_strimwidth((string) ($snapshot['_title'] ?? ''), 0, 500, '…'),
            'action' => $action, 'summary' => mb_strimwidth($summary, 0, 500, '…'),
            'changes' => array_map(fn ($pair) => [$clip($pair[0] ?? null), $clip($pair[1] ?? null)], $changes) ?: null,
            'note' => $clip($note), 'ip' => request()?->ip(),
        ]);
    }
}
