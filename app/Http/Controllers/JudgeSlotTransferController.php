<?php

namespace App\Http\Controllers;

use App\Models\{Competition, SlotTransfer};
use App\Services\{CompetitionScores, SlotTransfers};
use Illuminate\Http\Request;

/** Cổng giám khảo: tổ trưởng/tổ phó phụ trách khối THCS/THPT đề xuất chuyển suất giữa các lĩnh vực. */
class JudgeSlotTransferController extends Controller
{
    public function index(Request $request, Competition $competition, SlotTransfers $transfers, CompetitionScores $scores)
    {
        $panels = $transfers->panelsFor($competition, $request->user());
        abort_if($panels->isEmpty(), 403, 'Chỉ tổ trưởng, tổ phó của tổ chấm phụ trách khối THCS/THPT được đề xuất chuyển suất.');
        $audienceIds = $panels->flatMap->transfer_audience_ids->unique()->values();
        $audiences = $competition->audiences->whereIn('id', $audienceIds)->values();
        $categories = $competition->categories()->pluck('name', 'id');
        $summary = $scores->finalPreview($competition)['summary'];
        $history = SlotTransfer::with(['panel', 'proposer', 'reviewer'])->where('competition_id', $competition->id)
            ->whereIn('audience_id', $audienceIds)->latest('id')->get();

        return view('judge.slot-transfers', compact('competition', 'panels', 'audiences', 'categories', 'summary', 'history'));
    }

    public function store(Request $request, Competition $competition, SlotTransfers $transfers)
    {
        $data = $request->validate([
            'judge_panel_id' => ['required', 'integer'],
            'audience_id' => ['required', 'integer'],
            'from_category_id' => ['required', 'integer'],
            'to_category_id' => ['required', 'integer', 'different:from_category_id'],
            'slots' => ['required', 'integer', 'min:1', 'max:'.SlotTransfers::MAX_PER_AUDIENCE],
            'reason' => ['required', 'string', 'min:20', 'max:3000'],
            'basis' => ['required', 'string', 'min:10', 'max:2000'],
            'confirm' => ['accepted'],
        ], [
            'to_category_id.different' => 'Lĩnh vực nhận suất phải khác lĩnh vực chuyển suất.',
            'reason.required' => 'Vui lòng ghi lý do và căn cứ đề xuất chuyển suất.',
            'reason.min' => 'Lý do đề xuất cần nêu rõ căn cứ (ít nhất 20 ký tự).',
            'basis.required' => 'Vui lòng nêu nguyên tắc chuyển suất đã công bố trước khi chấm được áp dụng.',
            'basis.min' => 'Nguyên tắc áp dụng cần ghi rõ hơn (ít nhất 10 ký tự).',
            'confirm.accepted' => 'Vui lòng xác nhận đề xuất theo nguyên tắc đã công bố trước khi chấm.',
        ], ['slots' => 'số suất', 'audience_id' => 'khối', 'from_category_id' => 'lĩnh vực chuyển suất', 'to_category_id' => 'lĩnh vực nhận suất']);
        $panel = $transfers->panelsFor($competition, $request->user())->firstWhere('id', (int) $data['judge_panel_id']);
        abort_unless($panel, 403, 'Bạn không phải tổ trưởng/tổ phó của tổ này.');
        $transfers->propose($competition, $panel, $data, $request->user());

        return back()->with('success', 'Đã gửi đề xuất chuyển suất. Đề xuất chỉ có hiệu lực khi Ban Tổ chức duyệt.');
    }

    public function cancel(Request $request, Competition $competition, SlotTransfer $transfer, SlotTransfers $transfers)
    {
        abort_unless($transfer->competition_id === $competition->id, 404);
        abort_unless($transfer->proposed_by === $request->user()->id, 403, 'Chỉ người đề xuất được rút đề xuất.');
        $transfers->cancel($transfer, $request->user());

        return back()->with('success', 'Đã rút đề xuất chuyển suất.');
    }
}
