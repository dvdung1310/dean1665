{{-- Đề xuất chuyển suất giữa lĩnh vực (THCS, THPT) do Hội đồng/Ban Giám khảo gửi; Ban Tổ chức duyệt có ghi ý kiến. Cần $competition, $categories, $audiences, $slotTransfers, $canConfigure. --}}
@php($pendingTransfers = $slotTransfers->where('status', 'pending'))
<div class="slot-transfers" id="slot-transfers">
    <h3><i class="fa-solid fa-right-left" aria-hidden="true"></i> Đề xuất chuyển suất giữa lĩnh vực (THCS, THPT) @if($pendingTransfers->isNotEmpty())<span>{{ $pendingTransfers->count() }} chờ duyệt</span>@endif</h3>
    <p class="slot-transfers__hint">Hội đồng/Ban Giám khảo đề xuất chuyển suất trong cùng khối khi đủ căn cứ, theo nguyên tắc đã công bố trước khi chấm; tổng suất của khối không đổi và không vượt {{ \App\Services\SlotTransfers::MAX_PER_AUDIENCE }} dự án/khối. Suất chỉ thay đổi khi được duyệt tại đây; hệ thống không tự chuyển suất khi lĩnh vực thiếu hồ sơ.</p>
    @forelse($slotTransfers as $transfer)
        @php($current = $competition->categorySlots($transfer->audience_id))
        <article @class(['slot-transfer', $transfer->status])>
            <header>
                <b>{{ $audiences[$transfer->audience_id] ?? '—' }}: {{ $categories[$transfer->from_category_id] ?? '—' }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i> {{ $categories[$transfer->to_category_id] ?? '—' }} · {{ $transfer->slots }} suất</b>
                <span class="slot-transfer__status {{ $transfer->status }}">{{ $transfer->statusLabel() }}</span>
            </header>
            <p><small>Lý do, căn cứ:</small> {{ $transfer->reason }}</p>
            <p><small>Nguyên tắc đã công bố:</small> {{ $transfer->basis }}</p>
            <p class="slot-transfer__meta">{{ $transfer->panel?->name ?? 'Tổ chấm' }} · {{ $transfer->proposer?->name ?? '—' }} · {{ $transfer->created_at->format('d/m/Y H:i') }}</p>
            @if($transfer->isPending())
                <p class="slot-transfer__meta">Suất hiện tại: {{ $categories[$transfer->from_category_id] ?? '—' }} <b>{{ $current[$transfer->from_category_id] ?? 'chưa cấu hình' }}</b> · {{ $categories[$transfer->to_category_id] ?? '—' }} <b>{{ $current[$transfer->to_category_id] ?? 'chưa cấu hình' }}</b>@if(isset($current[$transfer->from_category_id], $current[$transfer->to_category_id])) → sau khi duyệt: <b>{{ $current[$transfer->from_category_id] - $transfer->slots }}</b> và <b>{{ $current[$transfer->to_category_id] + $transfer->slots }}</b>@endif</p>
                @if($canConfigure)
                <form method="post" action="{{ route('admin.competitions.slot-transfers.update', [$competition, $transfer]) }}" class="slot-transfer__form">
                    @csrf @method('patch')
                    <textarea name="review_note" rows="2" maxlength="2000" required placeholder="Ý kiến xét duyệt của Ban Tổ chức (bắt buộc)"></textarea>
                    <div><button name="decision" value="approve" class="approve" onclick="return confirm('Duyệt chuyển suất? Số suất theo lĩnh vực sẽ được cập nhật ngay.')"><i class="fa-solid fa-check" aria-hidden="true"></i> Duyệt</button><button name="decision" value="reject" class="reject"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Không duyệt</button></div>
                </form>
                @else
                <p class="slot-transfer__meta">Chỉ người có quyền phê duyệt kết quả được duyệt đề xuất.</p>
                @endif
            @elseif($transfer->status !== 'cancelled')
                <p class="slot-transfer__meta">Ban Tổ chức ({{ $transfer->reviewer?->name ?? '—' }}, {{ $transfer->reviewed_at?->format('d/m/Y H:i') }}): {{ $transfer->review_note }}@if($transfer->status === 'approved' && $transfer->slots_before) · Suất: {{ $categories[$transfer->from_category_id] ?? '' }} {{ $transfer->slots_before[$transfer->from_category_id] ?? '?' }}→{{ $transfer->slots_after[$transfer->from_category_id] ?? '?' }}, {{ $categories[$transfer->to_category_id] ?? '' }} {{ $transfer->slots_before[$transfer->to_category_id] ?? '?' }}→{{ $transfer->slots_after[$transfer->to_category_id] ?? '?' }}@endif</p>
            @endif
        </article>
    @empty
        <p class="slot-transfers__hint">Chưa có đề xuất chuyển suất nào.</p>
    @endforelse
</div>
<style>
.slot-transfer-banner{margin:0 0 13px;padding:10px 14px;border:1px solid #fedf89!important;border-radius:8px!important;background:#fffaeb;color:#93370d;font-size:13px}
.slot-transfer-banner a{color:#0b3d91;font-weight:700;margin-left:6px}
.slot-transfers{margin-top:14px;padding-top:12px;border-top:1px dashed #dbe3ed}
.slot-transfers h3{display:flex;align-items:center;gap:8px;margin:0 0 4px;color:#172b4d;font-size:14px}
.slot-transfers h3 span{padding:2px 8px;border-radius:999px!important;background:#fef0c7;color:#b54708;font-size:11.5px}
.slot-transfers__hint{margin:0 0 10px;color:#667085;font-size:12px;line-height:1.5}
.slot-transfer{margin:0 0 8px;padding:10px 12px;border:1px solid #e4e7ec!important;border-left:4px solid #98a2b3!important;border-radius:8px!important;background:#fff}
.slot-transfer.pending{border-left-color:#f79009!important}.slot-transfer.approved{border-left-color:#12b76a!important}.slot-transfer.rejected{border-left-color:#f04438!important}
.slot-transfer header{display:flex;justify-content:space-between;gap:10px;margin-bottom:4px;font-size:13.5px;color:#101828}
.slot-transfer p{margin:2px 0;font-size:12.5px;color:#344054;line-height:1.5;white-space:pre-line}
.slot-transfer p small{color:#667085;font-weight:700}
.slot-transfer__meta{color:#667085!important}
.slot-transfer__status{padding:2px 9px;border-radius:999px!important;font-size:11px;font-weight:700;white-space:nowrap;background:#f2f4f7;color:#475467}
.slot-transfer__status.pending{background:#fef0c7;color:#b54708}.slot-transfer__status.approved{background:#d1fadf;color:#027a48}.slot-transfer__status.rejected{background:#fee4e2;color:#b42318}
.slot-transfer__form{display:flex;flex-wrap:wrap;gap:8px;align-items:flex-end;margin-top:8px}
.slot-transfer__form textarea{flex:1 1 320px;padding:7px 9px;border:1px solid #cfd9e6!important;border-radius:7px!important;font-size:13px}
.slot-transfer__form div{display:flex;gap:6px}
.slot-transfer__form button{padding:8px 14px;border:0!important;border-radius:7px!important;color:#fff;font-size:13px;font-weight:700;cursor:pointer}
.slot-transfer__form .approve{background:#027a48}.slot-transfer__form .reject{background:#b42318}
</style>
