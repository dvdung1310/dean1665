@extends('layouts.admin')
@section('title', 'Talent Pool')
@section('content')
@include('admin.competitions.results.styles')
<style>
.talent-criterion-edit{padding:12px 0;border-bottom:1px dashed #dbe3ed}.talent-criterion-edit:last-of-type{border-bottom:0}
.talent-filter input[type=search]{max-width:300px}.talent-filter select{max-width:220px}
.talent-criteria{margin:12px 0;border:1px solid #dbe3ed;border-radius:8px;overflow:hidden}
.talent-criterion{display:grid;grid-template-columns:minmax(0,1fr) 170px;gap:16px;align-items:start;padding:12px 14px;border-bottom:1px solid #edf0f4}
.talent-criterion>div>b{color:#172b4d;font-size:13px}
.talent-indicators{margin-top:6px;color:#475467;font-size:12px;line-height:1.6}.talent-indicators span{display:block;color:#0b3d91;font-weight:700}
.talent-total{grid-template-columns:minmax(0,1fr) auto;align-items:center;border-bottom:0;background:#f4f7fc}.talent-total span{color:#0b3d91;font-weight:800;font-size:14px}
@media(max-width:700px){.talent-criterion{grid-template-columns:1fr}}
.talent-judged-wrap{overflow-x:auto}.talent-judged{width:100%;border-collapse:collapse;font-size:13px}
.talent-judged th,.talent-judged td{padding:9px 10px;border-bottom:1px solid #edf0f4;text-align:left;vertical-align:top}.talent-judged th{background:#f4f7fc;color:#344054}
.talent-judged tr.is-eligible td{background:#f0fdf4}
.talent-conditions{display:flex;flex-wrap:wrap;gap:4px}.talent-conditions span{padding:2px 7px;border-radius:10px!important;font-size:11px;font-weight:700;white-space:nowrap}
.talent-conditions .ok{background:#dcfce7;color:#166534}.talent-conditions .no{background:#fee4e2;color:#b42318}.talent-conditions .final{background:#0b3d91;color:#fff}
.talent-from-judges{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0 0 12px;padding:10px 12px;border-radius:8px!important;background:#eef4fc;color:#344054;font-size:13px}.talent-from-judges>i{color:#0b3d91}
</style>
<div class="competition-project-head">
    <div>
        <h1>{{ $competition->name }}</h1>
        <p>Đề xuất và xét cá nhân vào Talent Pool. Điểm, biểu quyết và nhận xét chỉ dùng nội bộ; bản công bố chỉ có cá nhân <b>đã phê duyệt</b>.</p>
    </div>
    <a href="{{ route('admin.competitions.reports.index', $competition) }}"><i class="fa-solid fa-file-export"></i> Báo cáo & xuất file</a>
</div>
@include('admin.competitions.talent._tabs')

@if($canApprove)
<details class="rs-card rs-details">
    <summary>05 tiêu chí xét</summary>
    <form method="post" action="{{ route('admin.competitions.talent.criteria', $competition) }}">
        @csrf @method('put')
        @foreach($criteria as $i => $item)
            <div class="talent-criterion-edit">
                <div class="rs-grid" style="grid-template-columns:minmax(0,1fr) 120px">
                    <label class="rs-field">Tiêu chí {{ $i + 1 }}<input name="criteria[{{ $i }}][name]" value="{{ old("criteria.$i.name", $item['name']) }}" maxlength="255" required></label>
                    <label class="rs-field">Điểm tối đa<input type="number" step="any" min="0" name="criteria[{{ $i }}][max]" value="{{ old("criteria.$i.max", $item['max']) }}" required></label>
                </div>
                <label class="rs-field">Biểu hiện cần xem xét<textarea name="criteria[{{ $i }}][indicators]" rows="3" maxlength="3000" placeholder="Mỗi biểu hiện một dòng, ví dụ: Chủ động đề xuất giải pháp mới…">{{ old("criteria.$i.indicators", $item['indicators']) }}</textarea></label>
            </div>
        @endforeach
        <button class="rs-btn" type="submit">Lưu tiêu chí</button>
    </form>
</details>
@endif

@if($judged->isNotEmpty())
@php
    $maxAll = array_sum(array_column($criteria, 'max'));
@endphp
<section class="rs-card">
    <h2>Kết quả chấm cá nhân của BGK Vòng chung kết</h2>
    <p>Điểm cá nhân là trung bình điểm của các thành viên BGK tham gia chấm. Điều kiện: từ <b>{{ number_format(\App\Services\TalentJudging::MIN_RATE * $maxAll, 0, ',', '.') }}/{{ number_format($maxAll, 0, ',', '.') }} điểm</b>, ít nhất <b>2/3</b> thành viên BGK có mặt đồng ý, tối đa <b>02 cá nhân/BGK</b> (không bắt buộc đủ).</p>
    <div class="talent-judged-wrap"><table class="talent-judged">
        <thead><tr><th>BGK</th><th>Thành viên</th><th>Dự án</th><th>Điểm cá nhân</th><th>Đồng ý / có mặt</th><th>Kết quả xét</th></tr></thead>
        <tbody>
        @foreach($judged->sortBy(fn ($item) => sprintf('%s|%09.2f', $item->panel, 1000 - $item->average)) as $item)
            <tr @class(['is-eligible' => $item->eligible])>
                <td>{{ $item->panel }}</td>
                <td><b>{{ $item->name }}</b></td>
                <td>{{ $projects[$item->project_id]->code ?? '' }} · {{ $projects[$item->project_id]->title ?? '' }}</td>
                <td><b>{{ number_format($item->average, 2, ',', '.') }}</b>/{{ number_format($item->max_total, 0, ',', '.') }}</td>
                <td>{{ $item->agree }}/{{ $item->present }}</td>
                <td>@include('admin.competitions.talent._conditions', ['item' => $item])</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</section>
@endif

<section class="rs-card">
    <h2>Thêm thí sinh nổi trội</h2>
    <p>Chỉ xét thành viên của <b>{{ $finalistCount }}</b> dự án Chung kết <a href="{{ route('admin.competitions.talent.index', [$competition, 'muc' => \App\Http\Controllers\Admin\TalentPoolController::PROJECTS]) }}">được giám khảo chọn vào Talent Pool</a>. Lọc dự án rồi chọn thành viên cần đề xuất.</p>
    <form class="rs-actions talent-filter" method="get" action="{{ route('admin.competitions.talent.index', $competition) }}">
        <input type="search" name="q" value="{{ $keyword }}" placeholder="Mã hoặc tên dự án" aria-label="Mã hoặc tên dự án">
        <select name="audience_id" aria-label="Đối tượng"><option value="">Tất cả đối tượng</option>@foreach($audiences as $id => $name)<option value="{{ $id }}" @selected((string) ($filters['audience_id'] ?? '') === (string) $id)>{{ $name }}</option>@endforeach</select>
        <select name="category_id" aria-label="Lĩnh vực"><option value="">Tất cả lĩnh vực</option>@foreach($categories as $id => $name)<option value="{{ $id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $id)>{{ $name }}</option>@endforeach</select>
        <button class="rs-btn light" type="submit"><i class="fa-solid fa-filter"></i> Lọc dự án</button>
        @if($searching)<a class="rs-btn light" href="{{ route('admin.competitions.talent.index', $competition) }}">Đặt lại</a>@endif
    </form>
    @if($searching)
        @forelse($found as $project)
            <div style="margin-top:14px"><b>{{ $project->title }}</b> <small style="color:#667085">{{ $project->code }} · {{ $project->audience }}</small>
                <div class="rs-actions" style="margin-top:6px">
                    @forelse($members[$project->id] ?? [] as $member)
                        <form method="post" action="{{ route('admin.competitions.talent.store', $competition) }}">@csrf<input type="hidden" name="member_id" value="{{ $member->id }}"><button class="rs-btn light" type="submit"><i class="fa-solid fa-plus"></i> {{ $member->name }}</button></form>
                    @empty
                        <span class="rs-hint" style="margin:0">Mọi thành viên đã có trong danh sách.</span>
                    @endforelse
                </div>
            </div>
        @empty
            <p class="rs-empty">Không có dự án Talent Pool phù hợp bộ lọc.</p>
        @endforelse
    @endif
</section>

@forelse($candidates as $candidate)
    @php
        $project = $projects[$candidate->project_id];
        $locked = $candidate->status === 'approved' && !$canApprove;
        $total = $candidate->total(count($criteria));
        $maxTotal = array_sum(array_column($criteria, 'max'));
        $rate = $candidate->voteRate();
        $fromJudges = $candidate->member_id ? $judged->get($candidate->member_id) : null;
        // Giữ nội dung vừa nhập nếu phiếu này lưu chưa thành công.
        $failed = (string) old('candidate') === (string) $candidate->id;
        $value = fn (string $field) => $failed ? old($field) : data_get($candidate, $field);
    @endphp
    <section class="rs-card">
        <div class="rs-actions" style="justify-content:space-between;margin-bottom:12px">
            <div><h2>{{ $candidate->name }} <span class="rs-badge {{ $candidate->status }}">{{ \App\Models\TalentCandidate::STATUSES[$candidate->status] }}</span></h2><span class="rs-hint">{{ $project->code }} · {{ $project->title }} · {{ $project->audience }} / {{ $project->category }}</span></div>
            <div class="rs-hint" style="margin:0"><b>Điểm cá nhân: {{ $total === null ? '……' : number_format($total, 2, ',', '.') }}/{{ number_format($maxTotal, 0, ',', '.') }} điểm</b>@if($rate !== null) · Biểu quyết: {{ number_format($rate * 100, 1, ',', '.') }}%@endif</div>
        </div>
        @if($fromJudges)
            <div class="talent-from-judges"><i class="fa-solid fa-gavel"></i><span><b>Điểm từ BGK chung kết · {{ $fromJudges->panel }}</b> — {{ $fromJudges->present }} giám khảo có mặt chấm, {{ $fromJudges->agree }} đồng ý. Điểm và biểu quyết lấy theo phiếu BGK, không sửa tại đây.</span>@include('admin.competitions.talent._conditions', ['item' => $fromJudges])</div>
        @endif
        <form method="post" action="{{ route('admin.competitions.talent.update', [$competition, $candidate]) }}">
            @csrf @method('put')
            <input type="hidden" name="candidate" value="{{ $candidate->id }}">
            <fieldset @disabled($locked) style="margin:0;padding:0;border:0">
            <div class="rs-grid">
                <label class="rs-field">Cơ sở giáo dục<input name="school" value="{{ $value('school') }}" maxlength="255"></label>
                <label class="rs-field">Vai trò<input name="role" value="{{ $value('role') }}" maxlength="255"></label>
                <label class="rs-field">Phiếu đồng ý<input type="number" min="0" name="votes_for" value="{{ $value('votes_for') }}" @disabled($fromJudges)></label>
                <label class="rs-field">Tổng số phiếu<input type="number" min="1" name="votes_total" value="{{ $value('votes_total') }}" @disabled($fromJudges)></label>
                <label class="rs-field">Trạng thái<select name="status">@foreach(\App\Models\TalentCandidate::STATUSES as $key => $label)@if($key !== 'approved' || $canApprove || $locked)<option value="{{ $key }}" @selected($value('status') === $key)>{{ $label }}</option>@endif @endforeach</select></label>
            </div>
            <div class="talent-criteria">
                @foreach($criteria as $i => $item)
                <div class="talent-criterion">
                    <div>
                        <b>{{ $i + 1 }}. {{ $item['name'] }}</b>
                        @if($item['indicators'] !== '')<div class="talent-indicators"><span>Biểu hiện cần xem xét:</span>{!! nl2br(e($item['indicators'])) !!}</div>@endif
                    </div>
                    <label class="rs-field">Điểm (tối đa {{ $item['max'] }})<input type="number" step="any" min="0" max="{{ $item['max'] }}" name="scores[{{ $i }}]" value="{{ $value('scores.'.$i) }}" @disabled($fromJudges)></label>
                </div>
                @endforeach
                <div class="talent-criterion talent-total"><b>Điểm cá nhân</b><span>{{ $total === null ? '……' : number_format($total, 2, ',', '.') }} / {{ number_format($maxTotal, 0, ',', '.') }} điểm</span></div>
            </div>
            <div class="rs-grid" style="grid-template-columns:repeat(auto-fit,minmax(260px,1fr))">
                <label class="rs-field">Nội dung nổi trội được ghi nhận<textarea name="highlights" rows="3" maxlength="5000" placeholder="Điểm nổi bật của thí sinh trong quá trình thực hiện và trình bày dự án…">{{ $value('highlights') }}</textarea></label>
                <label class="rs-field">Minh chứng<textarea name="evidence" rows="3" maxlength="5000">{{ $value('evidence') }}</textarea></label>
                <label class="rs-field">Nhận xét<textarea name="comments" rows="3" maxlength="5000">{{ $value('comments') }}</textarea></label>
            </div>
            </fieldset>
            <div class="rs-actions">
                @unless($locked)<button class="rs-btn" type="submit"><i class="fa-regular fa-floppy-disk"></i> Lưu</button>@endunless
                <a class="rs-btn light" href="{{ route('admin.competitions.reports.download', [$competition, 'phieu-ca-nhan', 'candidate_id' => $candidate->id]) }}"><i class="fa-regular fa-file-word"></i> In phiếu</a>
                @unless($locked)<button class="rs-btn danger" type="submit" form="remove-{{ $candidate->id }}">Gỡ khỏi danh sách</button>@endunless
            </div>
        </form>
        <form id="remove-{{ $candidate->id }}" method="post" action="{{ route('admin.competitions.talent.destroy', [$competition, $candidate]) }}" onsubmit="return confirm('Gỡ cá nhân này và xóa phiếu xét?')">@csrf @method('delete')</form>
    </section>
@empty
    <section class="rs-card"><p class="rs-empty">Chưa có cá nhân nào được đề xuất.</p></section>
@endforelse
@endsection
