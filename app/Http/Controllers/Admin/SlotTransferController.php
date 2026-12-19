<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Competition, SlotTransfer};
use App\Services\SlotTransfers;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Ban Tổ chức duyệt / không duyệt đề xuất chuyển suất giữa lĩnh vực; bắt buộc ghi ý kiến. */
class SlotTransferController extends Controller
{
    public function update(Request $request, Competition $competition, SlotTransfer $transfer, SlotTransfers $transfers)
    {
        abort_unless($transfer->competition_id === $competition->id, 404);
        abort_unless(CompetitionResultController::canApprove($request->user(), $competition), 403, 'Chỉ người có quyền phê duyệt kết quả được duyệt chuyển suất.');
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'review_note' => ['required', 'string', 'min:5', 'max:2000'],
        ], ['review_note.required' => 'Vui lòng ghi ý kiến xét duyệt.', 'review_note.min' => 'Ý kiến xét duyệt cần ít nhất 5 ký tự.']);
        $note = trim($data['review_note']);
        if ($data['decision'] === 'approve') {
            $transfers->approve($competition, $transfer, $note, $request->user());
            return back()->with('success', 'Đã duyệt chuyển suất; số suất theo lĩnh vực đã được cập nhật.');
        }
        $transfers->reject($transfer, $note, $request->user());

        return back()->with('success', 'Đã ghi nhận không duyệt đề xuất chuyển suất.');
    }
}
