<?php

namespace App\Services;

use App\Models\{Competition, JudgePanel, JudgePanelMember, SlotTransfer, User};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;

/**
 * Chuyển suất Chung kết giữa các lĩnh vực trong cùng khối THCS/THPT.
 * Hội đồng/Ban Giám khảo (tổ trưởng, tổ phó của tổ phụ trách khối) đề xuất có lý do và căn cứ nguyên tắc đã công bố;
 * Ban Tổ chức duyệt mới áp dụng. Hệ thống không bao giờ tự chuyển suất, kể cả khi lĩnh vực thiếu hồ sơ.
 */
class SlotTransfers
{
    /** Khối được phép chuyển suất giữa lĩnh vực và số dự án tối đa của mỗi khối. */
    public const AUDIENCE_KEYS = ['THCS', 'THPT'];
    public const MAX_PER_AUDIENCE = 30;

    public function __construct(private CompetitionTableManager $tables) {}

    /** Các khối áp dụng chuyển suất (theo tên khối). */
    public function audiences(Competition $competition): Collection
    {
        return $competition->audiences->filter(function ($audience) {
            $name = mb_strtoupper($audience->name);
            foreach (self::AUDIENCE_KEYS as $key) if (str_contains($name, $key)) return true;
            return false;
        })->values();
    }

    /** Tổ người dùng là tổ trưởng/tổ phó và phụ trách ít nhất một khối áp dụng; mỗi tổ kèm transfer_audience_ids. */
    public function panelsFor(Competition $competition, User $user): Collection
    {
        $judgesTable = $this->tables->table($competition, 'judges');
        if (!Schema::hasTable($judgesTable)) return collect();
        $judgeId = DB::table($judgesTable)->where('user_id', $user->id)->where('is_active', true)->value('id');
        if (!$judgeId) return collect();
        $allowed = $this->audiences($competition)->pluck('id')->map(fn ($id) => (int) $id);

        return $competition->judgePanels()
            ->whereHas('members', fn ($query) => $query->where('judge_id', $judgeId)->whereIn('role', JudgePanelMember::MANAGERS))
            ->get()
            ->each(fn (JudgePanel $panel) => $panel->transfer_audience_ids = $panel->audienceIds() ? $allowed->intersect($panel->audienceIds())->values()->all() : $allowed->all())
            ->filter(fn (JudgePanel $panel) => $panel->transfer_audience_ids)
            ->values();
    }

    public function propose(Competition $competition, JudgePanel $panel, array $data, User $user): SlotTransfer
    {
        $audienceId = (int) $data['audience_id'];
        $from = (int) $data['from_category_id'];
        $to = (int) $data['to_category_id'];
        $slots = (int) $data['slots'];
        if (!in_array($audienceId, $panel->transfer_audience_ids ?? [], true)) {
            throw ValidationException::withMessages(['audience_id' => 'Tổ của bạn không phụ trách khối này hoặc khối này không áp dụng chuyển suất.']);
        }
        $this->checkCategories($competition, $from, $to);
        $current = $competition->categorySlots($audienceId);
        $this->checkAvailable($competition, $audienceId, $current, $from, $to, $slots);

        return SlotTransfer::create([
            'competition_id' => $competition->id, 'audience_id' => $audienceId, 'from_category_id' => $from, 'to_category_id' => $to,
            'slots' => $slots, 'reason' => trim($data['reason']), 'basis' => trim($data['basis']),
            'judge_panel_id' => $panel->id, 'proposed_by' => $user->id, 'status' => 'pending',
        ]);
    }

    /** Ban Tổ chức duyệt: áp dụng vào cấu hình suất theo lĩnh vực (tổng suất của khối không đổi). */
    public function approve(Competition $competition, SlotTransfer $transfer, string $note, User $user): void
    {
        DB::transaction(function () use ($competition, $transfer, $note, $user) {
            $competition = Competition::whereKey($competition->id)->lockForUpdate()->firstOrFail();
            $transfer = SlotTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            if (!$transfer->isPending()) throw ValidationException::withMessages(['transfer' => 'Đề xuất này đã được xử lý.']);
            $before = $competition->categorySlots($transfer->audience_id);
            $this->checkAvailable($competition, $transfer->audience_id, $before, $transfer->from_category_id, $transfer->to_category_id, $transfer->slots);

            $after = $before;
            $after[$transfer->from_category_id] -= $transfer->slots;
            $after[$transfer->to_category_id] += $transfer->slots;
            $settings = $competition->result_settings ?? [];
            $settings['category_slots'][$transfer->audience_id] = $after;
            $competition->update(['result_settings' => $settings]);
            $transfer->update([
                'status' => 'approved', 'review_note' => $note, 'reviewed_by' => $user->id, 'reviewed_at' => now(),
                'slots_before' => $before, 'slots_after' => $after,
            ]);
        });
    }

    public function reject(SlotTransfer $transfer, string $note, User $user): void
    {
        if (!$transfer->isPending()) throw ValidationException::withMessages(['transfer' => 'Đề xuất này đã được xử lý.']);
        $transfer->update(['status' => 'rejected', 'review_note' => $note, 'reviewed_by' => $user->id, 'reviewed_at' => now()]);
    }

    public function cancel(SlotTransfer $transfer, User $user): void
    {
        if (!$transfer->isPending()) throw ValidationException::withMessages(['transfer' => 'Chỉ rút được đề xuất đang chờ duyệt.']);
        $transfer->update(['status' => 'cancelled', 'reviewed_by' => $user->id, 'reviewed_at' => now()]);
    }

    private function checkCategories(Competition $competition, int $from, int $to): void
    {
        $ids = $competition->categories()->pluck('id')->map(fn ($id) => (int) $id);
        if (!$ids->contains($from) || !$ids->contains($to)) throw ValidationException::withMessages(['from_category_id' => 'Lĩnh vực không thuộc cuộc thi này.']);
        if ($from === $to) throw ValidationException::withMessages(['to_category_id' => 'Lĩnh vực nhận suất phải khác lĩnh vực chuyển suất.']);
    }

    /**
     * Cả hai lĩnh vực phải có suất riêng theo cấu hình; lĩnh vực chuyển đi còn đủ suất;
     * khối không vượt tối đa 30 dự án và tổng suất các lĩnh vực không vượt suất của khối.
     */
    private function checkAvailable(Competition $competition, int $audienceId, array $current, int $from, int $to, int $slots): void
    {
        $categories = $competition->categories()->pluck('name', 'id');
        $cap = $competition->finalSlots($audienceId);
        if ($cap === null || $cap > self::MAX_PER_AUDIENCE) {
            throw ValidationException::withMessages(['audience_id' => 'Số suất của khối phải được cấu hình và không vượt '.self::MAX_PER_AUDIENCE.' dự án trước khi chuyển suất.']);
        }
        foreach ([$from, $to] as $id) {
            if (!array_key_exists($id, $current)) {
                throw ValidationException::withMessages(['from_category_id' => 'Lĩnh vực "'.($categories[$id] ?? $id).'" chưa có suất riêng theo cấu hình của khối, không thể chuyển suất.']);
            }
        }
        if ($slots < 1 || $current[$from] < $slots) {
            throw ValidationException::withMessages(['slots' => 'Lĩnh vực "'.$categories[$from].'" hiện chỉ có '.$current[$from].' suất, không đủ để chuyển '.$slots.' suất.']);
        }
        if (array_sum($current) > $cap) {
            throw ValidationException::withMessages(['slots' => 'Tổng suất theo lĩnh vực ('.array_sum($current).') đang vượt suất của khối ('.$cap.'); cần sửa cấu hình trước.']);
        }
    }
}
