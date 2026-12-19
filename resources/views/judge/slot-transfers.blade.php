@extends('layouts.judge')
@section('title', 'Đề xuất chuyển suất · '.$competition->name)
@section('content')
@php
    $max = \App\Services\SlotTransfers::MAX_PER_AUDIENCE;
    $pendingCount = $history->where('status', 'pending')->count();
@endphp
<a class="slot-back" href="{{ route('judge.competition.projects', $competition) }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Dự án được phân công</a>
<div class="judge-portal-head"><div><span>HỘI ĐỒNG / BAN GIÁM KHẢO</span><h1>Đề xuất chuyển suất giữa lĩnh vực</h1><p>{{ $competition->name }} · Áp dụng cho khối THCS và THPT</p></div></div>

<section class="slot-rules" aria-label="Nguyên tắc">
    <h2><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Nguyên tắc</h2>
    <ul>
        <li>Chỉ chuyển suất giữa các lĩnh vực <b>trong cùng một khối</b> (THCS hoặc THPT), khi <b>đủ căn cứ</b>.</li>
        <li>Tổng suất của khối không đổi và <b>không vượt {{ $max }} dự án/khối</b>.</li>
        <li>Đề xuất phải theo <b>nguyên tắc đã công bố trước khi chấm</b> và ghi rõ lý do.</li>
        <li>Đề xuất chỉ có hiệu lực khi <b>Ban Tổ chức duyệt</b>. Hệ thống không tự chuyển suất, kể cả khi một lĩnh vực thiếu hồ sơ.</li>
    </ul>
</section>

<div class="slot-grid">
@foreach($audiences as $audience)
    @php
        $info = $summary[$audience->id] ?? null;
        $configured = $competition->categorySlots($audience->id);
        $cap = $competition->finalSlots($audience->id);
    @endphp
    <section class="slot-card">
        <header><h2>{{ $audience->name }}</h2><strong>{{ $cap ?? '—' }} suất/khối</strong></header>
        <table>
            <thead><tr><th>Lĩnh vực</th><th title="Suất riêng theo cấu hình">Suất</th><th title="Dự án đã chốt điểm Vòng bán kết">Đã chốt</th><th title="Đang có trong danh sách dự kiến">Dự kiến</th></tr></thead>
            <tbody>
            @foreach($categories as $id => $name)
                @php
                    $slots = $configured[$id] ?? null;
                    $pool = $info['categories'][$id]['pool'] ?? 0;
                    $count = $info['categories'][$id]['count'] ?? 0;
                @endphp
                <tr>
                    <td>{{ $name }}</td>
                    <td><b>{{ $slots ?? '—' }}</b></td>
                    <td>{{ $pool }}</td>
                    <td>{{ $count }}@if($slots !== null && $pool < $slots)<span class="slot-short" title="Số hồ sơ đã chốt điểm ít hơn số suất. Chỉ là thông tin tham khảo, không tự chuyển suất.">thiếu {{ $slots - $pool }}</span>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @if(!$configured)<p class="slot-note">Khối chưa cấu hình suất riêng theo lĩnh vực. Cần Ban Tổ chức cấu hình trước khi chuyển suất.</p>@endif
        @if(($info['pending'] ?? 0) > 0)<p class="slot-note">{{ $info['pending'] }} dự án chưa chốt điểm, chưa được tính.</p>@endif
    </section>
@endforeach
</div>

<section class="slot-form-card">
    <h2><i class="fa-solid fa-right-left" aria-hidden="true"></i> Gửi đề xuất</h2>
    <form method="post" action="{{ route('judge.slot-transfers.store', $competition) }}" class="slot-form">
        @csrf
        @if($panels->count() > 1)
            <label><span>Đề xuất thay mặt tổ</span><select name="judge_panel_id" required>@foreach($panels as $panel)<option value="{{ $panel->id }}" @selected(old('judge_panel_id') == $panel->id)>{{ $panel->name }}</option>@endforeach</select></label>
        @else
            <input type="hidden" name="judge_panel_id" value="{{ $panels->first()->id }}">
            <label><span>Đề xuất thay mặt tổ</span><input value="{{ $panels->first()->name }}" disabled></label>
        @endif
        <label><span>Khối</span><select name="audience_id" required>@foreach($audiences as $audience)<option value="{{ $audience->id }}" @selected(old('audience_id') == $audience->id)>{{ $audience->name }}</option>@endforeach</select></label>
        <label><span>Chuyển suất từ lĩnh vực</span><select name="from_category_id" required><option value="">Chọn lĩnh vực</option>@foreach($categories as $id => $name)<option value="{{ $id }}" @selected(old('from_category_id') == $id)>{{ $name }}</option>@endforeach</select></label>
        <label><span>Sang lĩnh vực</span><select name="to_category_id" required><option value="">Chọn lĩnh vực</option>@foreach($categories as $id => $name)<option value="{{ $id }}" @selected(old('to_category_id') == $id)>{{ $name }}</option>@endforeach</select></label>
        <label><span>Số suất chuyển</span><input type="number" name="slots" min="1" max="{{ $max }}" value="{{ old('slots', 1) }}" required></label>
        <label class="wide"><span>Lý do và căn cứ đề xuất *</span><textarea name="reason" rows="4" minlength="20" maxlength="3000" required placeholder="VD: Lĩnh vực Y tế chỉ có 3 hồ sơ đạt ngưỡng điểm trong 6 suất; lĩnh vực Công nghiệp có 4 hồ sơ trên ngưỡng chưa có suất…">{{ old('reason') }}</textarea></label>
        <label class="wide"><span>Nguyên tắc đã công bố được áp dụng *</span><textarea name="basis" rows="2" minlength="10" maxlength="2000" required placeholder="VD: Mục … Thể lệ / Nguyên tắc xét chọn công bố ngày …">{{ old('basis') }}</textarea></label>
        <label class="wide slot-confirm"><input type="checkbox" name="confirm" value="1" @checked(old('confirm')) required> Tôi xác nhận đề xuất này theo nguyên tắc đã công bố trước khi chấm, có đủ căn cứ và không vượt {{ $max }} dự án/khối.</label>
        <div class="wide"><button type="submit"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Gửi đề xuất cho Ban Tổ chức</button></div>
    </form>
</section>

<section class="slot-history">
    <h2><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Đề xuất đã gửi @if($pendingCount)<span>{{ $pendingCount }} chờ duyệt</span>@endif</h2>
    @forelse($history as $item)
        <article @class(['slot-item', $item->status])>
            <header>
                <b>{{ $competition->audiences->firstWhere('id', $item->audience_id)?->name }}: {{ $categories[$item->from_category_id] ?? '—' }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i> {{ $categories[$item->to_category_id] ?? '—' }} · {{ $item->slots }} suất</b>
                <span class="slot-status {{ $item->status }}">{{ $item->statusLabel() }}</span>
            </header>
            <p><small>Lý do:</small> {{ $item->reason }}</p>
            <p><small>Nguyên tắc áp dụng:</small> {{ $item->basis }}</p>
            <footer>
                <span>{{ $item->panel?->name ?? 'Tổ chấm' }} · {{ $item->proposer?->name ?? '—' }} · {{ $item->created_at->format('d/m/Y H:i') }}</span>
                @if($item->reviewed_at && $item->status !== 'cancelled')<span>Ban Tổ chức ({{ $item->reviewer?->name ?? '—' }}, {{ $item->reviewed_at->format('d/m/Y H:i') }}): {{ $item->review_note }}</span>@endif
                @if($item->isPending() && $item->proposed_by === auth()->id())
                    <form method="post" action="{{ route('judge.slot-transfers.cancel', [$competition, $item]) }}" onsubmit="return confirm('Rút đề xuất này?')">@csrf<button type="submit" class="slot-cancel">Rút đề xuất</button></form>
                @endif
            </footer>
        </article>
    @empty
        <p class="slot-empty">Chưa có đề xuất chuyển suất nào.</p>
    @endforelse
</section>

<style>
.slot-back{display:inline-flex;align-items:center;gap:6px;margin:0 0 12px;color:#0b3d91;font-weight:600;font-size:14px}
.slot-rules,.slot-card,.slot-form-card,.slot-history{margin:0 0 16px;padding:16px 18px;border:1px solid #dbe3ed;border-radius:10px;background:#fff}
.slot-rules h2,.slot-form-card h2,.slot-history h2{display:flex;align-items:center;gap:8px;margin:0 0 10px;font-size:15px;color:#101828}
.slot-rules ul{margin:0;padding-left:20px;color:#344054;font-size:13.5px;line-height:1.7}
.slot-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px}
.slot-card header{display:flex;justify-content:space-between;align-items:baseline;margin-bottom:8px}
.slot-card h2{margin:0;font-size:15px;color:#101828}.slot-card header strong{color:#0b3d91;font-size:14px}
.slot-card table{width:100%;border-collapse:collapse;font-size:13px}
.slot-card th,.slot-card td{padding:6px 8px;border-bottom:1px solid #eef2f6;text-align:center}
.slot-card th:first-child,.slot-card td:first-child{text-align:left}
.slot-card th{color:#667085;font-size:11.5px;font-weight:700}
.slot-short{display:inline-block;margin-left:6px;padding:1px 6px;border-radius:5px;background:#fffaeb;color:#b54708;font-size:11px;font-weight:700}
.slot-note{margin:8px 0 0;color:#b54708;font-size:12px}
.slot-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}
.slot-form label{display:flex;flex-direction:column;gap:5px;font-size:13px;font-weight:600;color:#344054}
.slot-form .wide{grid-column:1/-1}
.slot-form input,.slot-form select,.slot-form textarea{padding:8px 10px;border:1px solid #cfd9e6;border-radius:7px;font-size:13.5px;font-weight:400;background:#fff}
.slot-form .slot-confirm{flex-direction:row;align-items:flex-start;gap:8px;font-weight:500;line-height:1.5}
.slot-form .slot-confirm input{margin-top:3px;width:16px;height:16px}
.slot-form button{padding:10px 18px;border:0;border-radius:8px;background:#0b3d91;color:#fff;font-size:14px;font-weight:700;cursor:pointer}
.slot-history h2 span{padding:2px 8px;border-radius:999px;background:#fef0c7;color:#b54708;font-size:12px}
.slot-item{padding:12px 14px;margin:0 0 10px;border:1px solid #e4e7ec;border-left:4px solid #98a2b3;border-radius:8px}
.slot-item.pending{border-left-color:#f79009}.slot-item.approved{border-left-color:#12b76a}.slot-item.rejected{border-left-color:#f04438}
.slot-item header{display:flex;justify-content:space-between;gap:10px;align-items:flex-start;margin-bottom:6px;font-size:14px;color:#101828}
.slot-item p{margin:3px 0;font-size:13px;color:#344054;line-height:1.5;white-space:pre-line}
.slot-item p small{color:#667085;font-weight:700}
.slot-item footer{display:flex;flex-wrap:wrap;justify-content:space-between;gap:6px 14px;margin-top:8px;color:#667085;font-size:12px}
.slot-status{padding:2px 9px;border-radius:999px;font-size:11.5px;font-weight:700;white-space:nowrap;background:#f2f4f7;color:#475467}
.slot-status.pending{background:#fef0c7;color:#b54708}.slot-status.approved{background:#d1fadf;color:#027a48}.slot-status.rejected{background:#fee4e2;color:#b42318}
.slot-cancel{padding:4px 10px;border:1px solid #d0d5dd;border-radius:6px;background:#fff;color:#b42318;font-size:12px;cursor:pointer}
.slot-empty{margin:0;color:#667085;font-size:13px}
</style>
@endsection
