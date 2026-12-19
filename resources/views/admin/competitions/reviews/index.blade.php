@extends('layouts.admin')
@section('title','Thẩm định hồ sơ')
@section('content')
@include('admin.competitions.reviews.styles')
@include('admin.competitions.projects.filter-styles')
<div class="competition-project-head">
    <div>
        <h1>{{ $competition->name }}</h1>
        <p>Có <b class="competition-project-count">{{ number_format($counts['all']) }}</b> dự án ở trạng thái <b>Thẩm định</b>. Chỉ hồ sơ <b>Hợp lệ</b> được đưa vào chấm.</p>
    </div>
    <a href="{{ route('admin.competitions.projects.index', $competition) }}"><i class="fa-solid fa-arrow-left"></i> Quản lý dự án</a>
</div>

@php
    $decisions = ['none' => 'Chưa thẩm định', 'valid' => 'Hợp lệ', 'supplement' => 'Yêu cầu bổ sung', 'supplemented' => 'Đơn vị đã bổ sung', 'invalid' => 'Không hợp lệ', 'moved' => 'Đã chuyển lĩnh vực'];
    $query = request()->except(['page', 'decision']);
@endphp
<nav class="review-summary" aria-label="Lọc theo kết quả">
    <a href="{{ route('admin.competitions.reviews.index', [$competition->id, ...$query]) }}" @class(['active' => blank($filters['decision'] ?? null)])><b>{{ $counts['all'] }}</b>Tất cả hồ sơ</a>
    @foreach($decisions as $key => $label)
        <a href="{{ route('admin.competitions.reviews.index', [$competition->id, ...$query, 'decision' => $key]) }}" @class(['active' => ($filters['decision'] ?? '') === $key])><b>{{ $counts[$key] }}</b>{{ $label }}</a>
    @endforeach
</nav>

<section class="competition-project-list has-export-menu">
    <form class="competition-project-filters" data-filter-collapsible method="get" action="{{ route('admin.competitions.reviews.index', $competition) }}">
        <label class="competition-project-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tên hoặc mã dự án..."></label>
        <label><span>Lĩnh vực</span><select name="category_id"><option value="">Tất cả lĩnh vực</option>@foreach($categories as $id => $name)<option value="{{ $id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $id)>{{ $name }}</option>@endforeach</select></label>
        <div class="project-filter-unit">
            <label><span>Đối tượng</span><select name="audience_id" data-project-filter-audience><option value="">Tất cả đối tượng</option>@foreach($audiences as $audience)<option value="{{ $audience->id }}" data-institution-group="{{ $audience->institutionGroup() }}" @selected((string) ($filters['audience_id'] ?? '') === (string) $audience->id)>{{ $audience->name }}</option>@endforeach</select></label>
            <label><span>Tỉnh/Thành phố</span><select name="province_id" data-project-filter-province><option value="">Tất cả tỉnh thành</option>@foreach($provinces as $province)<option value="{{ $province->id }}" @selected((string)($filters['province_id']??'')===(string)$province->id)>{{ $province->name }}</option>@endforeach</select></label>
            <div data-project-filter-institution @if(!in_array($audiences->find($filters['audience_id'] ?? null)?->institutionGroup(),['university','vocational']) || empty($filters['province_id'])) hidden @endif>
                <details data-institution-picker style="position:relative;margin-top:8px">
                    <summary style="cursor:pointer">Trường GDĐH/GDNN · <span data-institution-label></span></summary>
                    <div style="position:absolute;z-index:5;min-width:100%;padding:8px;background:#fff;border:1px solid #cfd9e6;border-radius:7px">
                <label><span>Tìm trường</span><input type="search" data-institution-search placeholder="Nhập tên trường…"></label>
                <label style="margin-top: 5px"><span>Chọn trường</span><select name="institution_id">
                    <option value="">Tất cả trường</option>
                    @foreach($institutions as $institution)
                        @if($institution->parent_id)<option value="{{ $institution->id }}" data-group="{{ $institution->quota_group }}" data-parent="{{ $institution->parent_id }}" @selected((string) ($filters['institution_id'] ?? '') === (string) $institution->id)>{{ $institution->name }}</option>@endif
                    @endforeach
                </select></label>
                    </div>
                </details>
            </div>
        </div>
        <label><span>Vòng thi</span><select name="current_round_id"><option value="">Tất cả vòng thi</option>@foreach($rounds as $id => $name)<option value="{{ $id }}" @selected((string) ($filters['current_round_id'] ?? '') === (string) $id)>{{ $name }}</option>@endforeach</select></label>
        <label><span>Kết quả thẩm định</span><select name="decision"><option value="">Tất cả kết quả</option>@foreach($decisions as $key => $label)<option value="{{ $key }}" @selected(($filters['decision'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
        <label class="competition-project-per-page"><span>Hiển thị</span><select name="per_page">@foreach([20,50,100,200,300,400,500] as $size)<option value="{{ $size }}" @selected($perPage === $size)>{{ $size }} dòng</option>@endforeach</select></label>
        <div class="project-filter-actions">
        <button type="button" class="filter-toggle" data-filter-toggle aria-expanded="false" title="Thêm bộ lọc"><i class="fa-solid fa-sliders"></i> Bộ lọc <sup>+</sup></button>
        <button class="competition-filter-submit" type="submit"><i class="fa-solid fa-filter"></i> Lọc</button>
        @if(collect($filters)->except('per_page')->filter(fn ($value) => filled($value))->isNotEmpty())<a class="competition-filter-reset" href="{{ route('admin.competitions.reviews.index', $competition) }}" title="Xóa bộ lọc"><i class="fa-solid fa-rotate-left"></i></a>@endif
        @if(collect(['competition.reviews', 'submissions.projects.export'])->contains(fn ($permission) => auth()->user()->hasCompetitionPermission($competition, $permission)))
            <a class="competition-export-excel" href="{{ route('admin.competitions.reports.eligibility', [$competition->id, ...request()->except(['page', 'per_page'])]) }}" title="02. Bảng thẩm định tính hợp lệ (theo bộ lọc hiện tại)"><i class="fa-solid fa-file-excel"></i> Xuất bảng thẩm định</a>
        @endif
        </div>
        <div class="filter-extra filter-extra-row"><label><span>Sắp xếp theo điểm</span><select name="sort"><option value="">Mới nộp trước</option><option value="score_desc" @selected(($filters['sort']??'')==='score_desc')>Điểm cao → thấp</option><option value="score_asc" @selected(($filters['sort']??'')==='score_asc')>Điểm thấp → cao</option></select></label></div>
    </form>
    <div class="competition-project-table-wrap">
        <table class="competition-project-table compact">
            <thead><tr><th>ID</th><th>Tiêu đề</th><th>Lĩnh vực</th><th>Đối tượng</th><th>Vòng thi</th><th>Kết quả thẩm định</th><th>TK quản lý</th><th>Thời gian nộp</th><th>Điểm TB</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($projects as $project)
                @php
                    $review = $project->review;
                    $officer = $project->data['officer'] ?? [];
                @endphp
                <tr>
                    <td>{{ $project->id }}</td>
                    <td><div class="competition-project-title"><a href="{{ route('admin.competitions.reviews.show', [$competition, $project->id]) }}">{{ $project->title }}</a></div><small class="review-cell-note">{{ $project->code }}</small></td>
                    <td>{{ $categories[$project->category_id] ?? '—' }}@if($review?->categoryChanged())<small class="review-cell-note">Ban đầu: {{ $review->original_category_name ?: 'chưa chọn' }}</small>@endif</td>
                    <td>{{ $audiences->find($project->audience_id)?->name ?? '—' }}<small class="review-cell-note">{{ $project->data['institution']['name'] ?? '' }}</small></td>
                    <td>
                        @if($canEdit && $rounds->isNotEmpty())
                            <form method="post" action="{{ route('admin.competitions.reviews.round', [$competition, $project->id]) }}">@csrf @method('patch')
                                <select class="review-inline-select" name="current_round_id" onchange="this.form.submit()" aria-label="Vòng thi">
                                    @unless($rounds->has($project->current_round_id))<option value="" disabled selected>— Chọn vòng —</option>@endunless
                                    @foreach($rounds as $id => $name)<option value="{{ $id }}" @selected((int) $project->current_round_id === (int) $id)>{{ $name }}</option>@endforeach
                                </select>
                            </form>
                        @else
                            {{ $rounds[$project->current_round_id] ?? '—' }}
                        @endif
                    </td>
                    <td>
                        @if($canEdit)
                            <form class="review-inline-form" method="post" action="{{ route('admin.competitions.reviews.update', [$competition, $project->id]) }}" data-review-inline>@csrf @method('put')
                                <input type="hidden" name="back" value="1">
                                <select class="review-inline-select {{ $review?->decision }}" name="decision" aria-label="Kết quả thẩm định" data-review-inline-decision data-current="{{ $review?->decision }}">
                                    @unless($review?->decision)<option value="" disabled selected>Chưa thẩm định</option>@endunless
                                    @foreach(\App\Models\ProjectReview::DECISIONS as $value => $label)<option value="{{ $value }}" @selected($review?->decision === $value)>{{ $label }}</option>@endforeach
                                </select>
                                <div class="review-inline-extra" data-review-inline-extra hidden>
                                    <textarea name="reason" rows="3" maxlength="5000" placeholder="Lý do / nội dung cần bổ sung…">{{ $review?->reason }}</textarea>
                                    <label data-review-inline-deadline><span>Hạn bổ sung</span><input type="datetime-local" name="supplement_deadline" value="{{ $review?->supplement_deadline?->isFuture() ? $review->supplement_deadline->format('Y-m-d\TH:i') : '' }}" min="{{ now()->format('Y-m-d\TH:i') }}"></label>
                                    <label class="review-inline-check"><input type="checkbox" name="skip_notify" value="1"> Không gửi email</label>
                                    <div class="review-inline-buttons"><button type="submit">Lưu</button><button type="button" data-review-inline-cancel>Hủy</button></div>
                                </div>
                            </form>
                        @else
                        <span class="review-badge {{ $review?->decision }}">{{ $review?->decisionLabel() ?? 'Chưa thẩm định' }}</span>
                        @endif
                        @if($review?->decision === 'supplement')
                            <small class="review-cell-note">Hạn: {{ $review->supplement_deadline?->format('d/m/Y H:i') ?? '—' }}@if($review->supplement_deadline?->isPast()) (quá hạn)@endif</small>
                            @if($review->supplemented_at)<span class="review-badge supplemented">Đã bổ sung {{ $review->supplemented_at->format('d/m H:i') }}</span>@endif
                        @endif
                        @if($review?->reason)<small class="review-cell-note" title="{{ $review->reason }}">{{ \Illuminate\Support\Str::limit($review->reason, 70) }}</small>@endif
                    </td>
                    <td><a class="project-manager-link" href="mailto:{{ $officer['email'] ?? '' }}">{{ $project->submitted_by ?? '—' }}</a><small class="project-manager-name">{{ $officer['name'] ?? '' }}</small></td>
                    <td>{{ $project->submitted_at ? \Carbon\Carbon::parse($project->submitted_at)->format('d/m/Y H:i') : '—' }}</td>
                    <td><b class="project-score">{{ $project->average_score !== null ? number_format((float) $project->average_score, 1) : '0' }}</b></td>
                    <td><div class="project-row-actions"><a href="{{ route('admin.competitions.reviews.show', [$competition, $project->id]) }}"><i class="fa-solid fa-clipboard-check"></i> Thẩm định</a><a href="{{ route('admin.competitions.projects.show', [$competition, $project->id]) }}"><i class="fa-regular fa-eye"></i> Xem</a></div></td>
                </tr>
            @empty
                <tr><td colspan="10"><div class="competition-project-empty"><i class="fa-regular fa-folder-open"></i><b>Chưa có dự án nào</b><span>Chưa có dự án ở trạng thái Thẩm định{{ collect($filters)->except('per_page')->filter()->isNotEmpty() ? ' theo bộ lọc này' : '' }}.</span></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($projects->hasPages())<div class="competition-project-pagination">{{ $projects->links() }}</div>@endif
</section>
@include('admin.competitions.projects.filter-script')
@include('admin.partials.collapsible-filters')
@if($canEdit)
<script>
document.querySelectorAll('[data-review-inline]').forEach(form => {
    const select = form.querySelector('[data-review-inline-decision]');
    const extra = form.querySelector('[data-review-inline-extra]');
    const deadline = form.querySelector('[data-review-inline-deadline]');
    const reset = () => { select.value = select.dataset.current || ''; extra.hidden = true; };
    select.addEventListener('change', () => {
        // "Hợp lệ" lưu ngay; "Yêu cầu bổ sung" / "Không hợp lệ" cần ghi lý do (và hạn bổ sung) trước khi lưu.
        if (select.value === 'valid') {
            if (confirm('Xác nhận hồ sơ Hợp lệ?')) form.submit(); else reset();
            return;
        }
        extra.hidden = false;
        deadline.hidden = select.value !== 'supplement';
        form.querySelector('textarea').focus();
    });
    form.querySelector('[data-review-inline-cancel]').addEventListener('click', reset);
    form.addEventListener('submit', event => {
        const reason = form.querySelector('textarea').value.trim();
        const due = deadline.querySelector('input');
        if (!reason) { event.preventDefault(); alert('Vui lòng ghi lý do / nội dung cần bổ sung.'); return; }
        if (select.value === 'supplement' && !due.value) { event.preventDefault(); alert('Vui lòng chọn thời hạn bổ sung.'); return; }
        if (select.value !== 'supplement') due.value = '';
    });
});
</script>
@endif
@endsection
