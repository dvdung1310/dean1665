@extends('layouts.admin')
@section('title', 'Xét chọn & giải thưởng')
@section('content')
@include('admin.competitions.results.styles')
@php
    $models = \App\Models\CompetitionResult::class;
    $isFinal = $tab === 'chung-ket';
    $amounts = $competition->awardAmounts();
@endphp
<div class="competition-project-head">
    <div>
        <h1>{{ $competition->name }}</h1>
        <p>{{ $isFinal ? 'Chọn dự án vào Chung kết theo điểm bán kết. Chọn ngoài số suất hoặc bỏ dự án trong số suất đều phải ghi lý do.' : 'Xếp giải cho dự án Chung kết. Mỗi dự án chỉ nhận một giải.' }} Chỉ mục <b>đã duyệt</b> mới có trong bản công bố.</p>
    </div>
    <a href="{{ route('admin.competitions.reports.index', $competition) }}"><i class="fa-solid fa-file-export"></i> Báo cáo & xuất file</a>
</div>

<nav class="rs-tabs" aria-label="Nội dung xét">
    @foreach($tabs as $key => $label)<a href="{{ route('admin.competitions.results.index', [$competition, 'muc' => $key]) }}" @class(['active' => $tab === $key])>{{ $label }}</a>@endforeach
</nav>

@if($canApprove)
<details class="rs-card rs-details">
    <summary>Số suất Chung kết và mức thưởng</summary>
    <form method="post" action="{{ route('admin.competitions.results.settings', $competition) }}">
        @csrf @method('put')
        <p class="rs-hint">Số suất vào Chung kết theo khối và theo lĩnh vực.</p>
        @include('admin.competitions.results._slots', ['categories' => $competition->categories])
        <p class="rs-hint">Mức thưởng mỗi giải (đồng). Giải đã duyệt giữ nguyên mức tại thời điểm duyệt.</p>
        <div class="rs-grid">@foreach($models::AWARDS as $level => $label)<label class="rs-field">{{ $label }}<input type="number" min="0" step="1000" name="award_amounts[{{ $level }}]" value="{{ $amounts[$level] }}"></label>@endforeach</div>
        <button class="rs-btn" type="submit">Lưu cấu hình</button>
    </form>
</details>
@endif

@php
    $baseQuery = ['muc' => $tab];
    $groups = $audiences->mapWithKeys(fn ($audience) => [$audience->id => $audience->institutionGroup()]);
    $activeFilters = collect($filters)->filter(fn ($value) => filled($value));
@endphp
<form @class(['project-scoring-filters']) data-filter-collapsible method="get" action="{{ route('admin.competitions.results.index', $competition) }}">
    <input type="hidden" name="muc" value="{{ $tab }}">
    <label><span>ID hoặc tiêu đề</span><input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tìm ID, mã, tên dự án"></label>
    <label><span>Lĩnh vực</span><select name="category_id"><option value="">Tất cả lĩnh vực</option>@foreach($categories as $id => $name)<option value="{{ $id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $id)>{{ $name }}</option>@endforeach</select></label>
    <label><span>Đối tượng</span><select name="audience_id" data-project-filter-audience><option value="">Tất cả đối tượng</option>@foreach($audiences as $audience)<option value="{{ $audience->id }}" data-institution-group="{{ $groups[$audience->id] }}" @selected($audienceId === $audience->id)>{{ $audience->name }}</option>@endforeach</select></label>
    <label><span>{{ $isFinal ? 'Kết quả xét' : 'Loại giải' }}</span><select name="status"><option value="">Tất cả</option>@foreach($statuses as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
    <button type="button" class="filter-toggle" data-filter-toggle aria-expanded="false" title="Thêm bộ lọc"><i class="fa-solid fa-sliders"></i> Bộ lọc <sup>+</sup></button>
    <button><i class="fa-solid fa-filter"></i> Lọc</button>
    @if($activeFilters->isNotEmpty())<a href="{{ route('admin.competitions.results.index', [$competition] + $baseQuery) }}">Đặt lại</a>@endif
    <div class="filter-extra filter-extra-row">
        <label><span>Tỉnh/Thành phố</span><select name="province_id" data-project-filter-province><option value="">Tất cả tỉnh thành</option>@foreach($provinces as $province)<option value="{{ $province->id }}" @selected((string) ($filters['province_id'] ?? '') === (string) $province->id)>{{ $province->name }}</option>@endforeach</select></label>
        <div class="scoring-institution-filter" data-project-filter-institution @if(!in_array($groups[$audienceId] ?? null, ['university', 'vocational'], true) || empty($filters['province_id'])) hidden @endif><span>Trường GDĐH/GDNN</span><details data-institution-picker><summary><span data-institution-label></span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></summary><div><label><span>Tìm trường</span><input type="search" data-institution-search placeholder="Nhập tên trường…"></label><label><span>Chọn trường</span><select name="institution_id"><option value="">Tất cả trường</option>@foreach($institutions as $institution)@if($institution->parent_id)<option value="{{ $institution->id }}" data-group="{{ $institution->quota_group }}" data-parent="{{ $institution->parent_id }}" @selected((string) ($filters['institution_id'] ?? '') === (string) $institution->id)>{{ $institution->name }}</option>@endif @endforeach</select></label></div></details></div>
        <label><span>Sắp xếp theo điểm</span><select name="sort"><option value="">Theo khối và hạng</option><option value="score_desc" @selected(($filters['sort'] ?? '') === 'score_desc')>Điểm cao → thấp</option><option value="score_asc" @selected(($filters['sort'] ?? '') === 'score_asc')>Điểm thấp → cao</option></select></label>
    </div>
</form>

<nav class="rs-tabs rs-audience-summary" aria-label="Tổng hợp theo khối">
    <a href="{{ route('admin.competitions.results.index', [$competition] + request()->except(['audience_id', 'page', 'institution_id'])) }}" @class(['active' => !$audienceId])>Tất cả khối</a>
    @foreach($audiences as $audience)
        <a href="{{ route('admin.competitions.results.index', [$competition] + request()->except(['audience_id', 'page', 'institution_id']) + ['audience_id' => $audience->id]) }}" @class(['active' => $audienceId === $audience->id])>{{ $audience->name }} · đã duyệt {{ $counts['approved'][$audience->id] ?? 0 }}{{ $isFinal && $competition->finalSlots($audience->id) !== null ? '/'.$competition->finalSlots($audience->id).' suất' : '/'.($counts['total'][$audience->id] ?? 0) }}</a>
    @endforeach
</nav>

@if($projects->isEmpty())
    <section class="project-scoring-table"><table><tbody><tr><td class="scoring-empty"><i class="fa-solid fa-ranking-star"></i><b>{{ $activeFilters->isNotEmpty() ? 'Không có dự án phù hợp bộ lọc' : ($isFinal ? 'Chưa có dự án Hợp lệ để xét' : 'Chưa có dự án nào ở Chung kết') }}</b><span>{{ $activeFilters->isNotEmpty() ? 'Hãy thay đổi điều kiện lọc.' : ($isFinal ? '' : 'Hãy duyệt danh sách Chung kết trước.') }}</span></td></tr></tbody></table></section>
@else
<form method="post" action="{{ route('admin.competitions.results.update', $competition) }}">
    @csrf @method('put')
    <input type="hidden" name="muc" value="{{ $tab }}">
    <section class="project-scoring-table rs-result-table">
    <table>
        <thead><tr><th class="num">Hạng</th><th>ID dự án</th><th>Tiêu đề</th><th>Lĩnh vực</th><th>Đối tượng</th><th>Giám khảo và điểm chấm</th><th class="num">Điểm TB {{ $isFinal ? 'bán kết' : 'chung kết' }}</th>
            @if($isFinal)<th style="min-width:190px">Kết quả xét</th><th style="min-width:220px">Lý do điều chỉnh</th>
            @else<th style="min-width:150px">Loại giải</th><th style="min-width:170px">Hình thức khen thưởng</th><th style="min-width:130px">Mức thưởng (đồng)</th><th style="min-width:140px">Nguồn</th><th style="min-width:130px">Trạng thái</th>@endif
        </tr></thead>
        <tbody>
        @foreach($projects as $project)
            @php
                $result = $results->get($project->id);
                $value = fn (string $field) => old("results.{$project->id}.{$field}", $result?->{$field});
                $name = fn (string $field) => "results[{$project->id}][{$field}]";
                $locked = !$canApprove && ($isFinal ? $result?->final_status : $result?->award_status) === 'approved';
                $judgeScores = collect($project->judges ?? [])->pluck('total')->filter(fn ($score) => $score !== null);
                $gapWarning = $judgeScores->count() >= 2 && ($judgeScores->max() - $judgeScores->min()) >= 20;
            @endphp
            <tr @class(['is-approved' => ($isFinal ? $result?->final_status : $result?->award_status) === 'approved'])>
                <td class="num"><b>{{ $project->rank ?? '—' }}</b></td>
                <td><a href="{{ route('admin.competitions.scoring.show', [$competition, $project->id, 'vong' => $isFinal ? 'ban-ket' : 'chung-ket']) }}">{{ $project->id }}</a></td>
                <td><a href="{{ route('admin.competitions.projects.show', [$competition, $project->id]) }}"><b>{{ $project->title }}</b></a><small class="rs-sub">{{ $project->code }}@if($project->sender) · {{ $project->sender }}@endif</small></td>
                <td>{{ $project->category ?: '—' }}</td>
                <td>{{ $project->audience ?: '—' }}</td>
                <td @class(['score-difference-warning' => $gapWarning])><div class="project-judge-chips">@forelse($project->judges ?? [] as $judge)<span class="{{ $judge->total !== null ? 'has-score' : 'pending' }}"><b>{{ $judge->name }}</b><em>{{ $judge->total !== null ? number_format($judge->total, 2, ',', '.').' điểm' : 'Chưa chấm' }}</em></span>@empty<em>Chưa phân công</em>@endforelse</div></td>
                <td class="num"><strong>{{ $project->average === null ? '—' : number_format($project->average, 2, ',', '.') }}</strong>@if($project->average !== null && !$project->locked)<small class="rs-sub">tạm tính</small>@endif</td>
                @if($isFinal)
                    <td><select name="{{ $name('final_status') }}" aria-label="Kết quả xét {{ $project->code }}" @disabled($locked)><option value="">Chưa xét</option>@foreach($models::FINAL_STATUSES as $key => $label)@if($key !== 'approved' || $canApprove || $locked)<option value="{{ $key }}" @selected($value('final_status') === $key)>{{ $label }}</option>@endif @endforeach</select></td>
                    <td><textarea name="{{ $name('final_note') }}" rows="1" maxlength="2000" aria-label="Lý do điều chỉnh {{ $project->code }}" @disabled($locked)>{{ $value('final_note') }}</textarea></td>
                @else
                    <td><select name="{{ $name('award_level') }}" aria-label="Loại giải {{ $project->code }}" @disabled($locked)><option value="">Không có giải</option>@foreach($models::AWARDS as $key => $label)<option value="{{ $key }}" @selected($value('award_level') === $key)>{{ $label }}</option>@endforeach</select></td>
                    <td><input name="{{ $name('award_form') }}" value="{{ $value('award_form') }}" maxlength="255" placeholder="VD: Bằng khen của Bộ trưởng" aria-label="Hình thức khen thưởng {{ $project->code }}" @disabled($locked)></td>
                    <td><input type="number" min="0" step="1000" name="{{ $name('award_amount') }}" value="{{ $value('award_amount') }}" placeholder="{{ $result?->award_level ? $amounts[$result->award_level] : 'Theo cấu hình' }}" aria-label="Mức thưởng {{ $project->code }}" @disabled($locked)></td>
                    <td><select name="{{ $name('award_source') }}" aria-label="Nguồn kinh phí {{ $project->code }}" @disabled($locked)><option value="">Chưa xác nhận</option>@foreach($models::SOURCES as $key => $label)<option value="{{ $key }}" @selected($value('award_source') === $key)>{{ $label }}</option>@endforeach</select></td>
                    <td><select name="{{ $name('award_status') }}" aria-label="Trạng thái duyệt {{ $project->code }}" @disabled($locked)>@foreach($models::AWARD_STATUSES as $key => $label)@if($key !== 'approved' || $canApprove || $locked)<option value="{{ $key }}" @selected($value('award_status') === $key)>{{ $label }}</option>@endif @endforeach</select></td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table>
    @if($projects->hasPages())<div class="project-scoring-pagination">{{ $projects->links() }}</div>@endif
    </section>
    <div class="rs-actions" style="margin-top:14px"><button class="rs-btn" type="submit"><i class="fa-regular fa-floppy-disk"></i> Lưu trang này</button><span class="rs-hint" style="margin:0">{{ $isFinal ? 'Dự án được duyệt vào Chung kết sẽ tự chuyển vòng thi sang Vòng chung kết.' : '' }} Hãy lưu trước khi chuyển trang hoặc đổi bộ lọc.</span></div>
</form>
@endif
<style>
.rs-audience-summary{margin:0 0 12px}
.rs-result-table table{min-width:1280px}
.rs-result-table tbody tr{cursor:default}
.rs-result-table tr.is-approved td{background:#f0fdf4}
.rs-result-table td.num,.rs-result-table th.num{text-align:center}
.rs-result-table .rs-sub{display:block;margin-top:3px;color:#667085;font-size:11px;font-weight:400}
.rs-result-table select,.rs-result-table input,.rs-result-table textarea{width:100%;min-height:34px;padding:6px 8px;border:1px solid #cfd9e6;border-radius:6px;background:#fff;font-size:12px}
</style>
@include('admin.competitions.projects.filter-script')
@include('admin.partials.collapsible-filters')
@endsection
