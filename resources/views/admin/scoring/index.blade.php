@extends('layouts.admin')
@section('title','Chấm điểm thi · '.$competition->name)
@section('content')
<nav class="scoring-stage-tabs" aria-label="Vòng chấm">@foreach(\App\Http\Controllers\JudgePortalController::STAGES as $key => $config)<a href="{{ route('admin.competitions.scoring.index', [$competition, 'vong' => $key]) }}" @class(['active' => $stage === $key])><i class="fa-solid {{ $key === 'chung-ket' ? 'fa-trophy' : 'fa-clipboard-check' }}" aria-hidden="true"></i> {{ $config['round'] }}</a>@endforeach</nav>
<style>.scoring-stage-tabs{display:flex;gap:6px;margin:0 0 14px;padding:5px;border:1px solid #dbe3ed!important;border-radius:10px!important;background:#fff;width:max-content;max-width:100%}.scoring-stage-tabs a{display:inline-flex;align-items:center;gap:8px;padding:8px 16px;border-radius:7px!important;color:#475467;font-size:14px;font-weight:700;text-decoration:none;white-space:nowrap}.scoring-stage-tabs a:hover{background:#f4f7fc;color:#0b3d91}.scoring-stage-tabs a.active{background:#0b3d91;color:#fff}
@media(min-width:1051px){.project-scoring-filters.has-mode{grid-template-columns:minmax(145px,1.3fr) repeat(4,minmax(100px,1fr)) auto auto auto auto}}
.final-preview{margin:0 0 13px;padding:14px;border:1px solid #83a7d6!important;border-radius:9px!important;background:#fff}
.final-preview__head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:10px}
.final-preview__head h2{margin:0;color:#172b4d;font-size:16px}.final-preview__head p{margin:4px 0 0;color:#667085;font-size:12px;line-height:1.5}
.final-preview__total{padding:6px 12px;border-radius:20px!important;background:#0b3d91;color:#fff;font-size:13px;font-weight:800;white-space:nowrap}
.final-preview__grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:10px}
.final-preview__card{padding:10px 12px;border:1px solid #dbe3ed!important;border-radius:8px!important;background:#f7f9fc}
.final-preview__card header{display:flex;justify-content:space-between;align-items:baseline;gap:8px;margin-bottom:6px}
.final-preview__card header b{color:#101828;font-size:14px}.final-preview__card header strong{color:#0b3d91;font-size:15px}
.final-preview__card header strong.short{color:#b54708}
.final-preview__card ul{margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:3px}
.final-preview__card li{display:flex;justify-content:space-between;gap:8px;color:#475467;font-size:12px}
.final-preview__card li span:last-child{white-space:nowrap;font-weight:700;color:#344054}
.final-preview__card small{display:block;margin-top:6px;color:#b54708;font-size:11px}
.final-preview__config{margin-top:10px}.final-preview__config summary{cursor:pointer;color:#0b3d91;font-size:13px;font-weight:700}
.final-preview__config button{padding:8px 14px;border:0!important;border-radius:7px!important;background:#0b3d91;color:#fff;font-size:13px;font-weight:700;cursor:pointer}
.preview-rank{display:inline-flex;flex-direction:column;align-items:center;gap:2px;min-width:44px}
.preview-rank b{color:#0b3d91;font-size:15px}.preview-rank small{color:#667085;font-size:10px;white-space:nowrap}
.preview-tie{display:inline-flex;align-items:center;gap:4px;margin-top:4px;padding:2px 6px;border-radius:5px!important;background:#fffaeb;color:#b54708;font-size:10px;font-weight:700}
.preview-audience-row td{background:#eaf0f8!important;color:#0b3d91;font-weight:800;font-size:13px}
</style>
<form @class(['project-scoring-filters', 'has-mode' => $stage === 'ban-ket']) data-filter-collapsible method="get"><input type="hidden" name="vong" value="{{ $stage }}"><label><span>ID hoặc tiêu đề</span><input name="q" value="{{ $filters['q']??'' }}" placeholder="Tìm ID, tên dự án"></label>@if($stage === 'ban-ket')<label><span>Chế độ xem</span><select name="che_do"><option value="">Tất cả dự án</option><option value="{{ \App\Http\Controllers\Admin\CompetitionScoringController::PREVIEW }}" @selected($preview)>Danh sách dự kiến Chung kết</option></select></label>@endif<label><span>Lĩnh vực</span><select name="category_id"><option value="">Tất cả lĩnh vực</option>@foreach($categories as $id=>$name)<option value="{{ $id }}" @selected((string)($filters['category_id']??'')===(string)$id)>{{ $name }}</option>@endforeach</select></label><label><span>Đối tượng</span><select name="audience_id" data-project-filter-audience><option value="">Tất cả đối tượng</option>@foreach($audiences as $id=>$name)<option value="{{ $id }}" data-institution-group="{{ $audienceGroups[$id] ?? '' }}" @selected((string)($filters['audience_id']??'')===(string)$id)>{{ $name }}</option>@endforeach</select></label><label><span>Giám khảo</span><select name="judge_id"><option value="">Tất cả giám khảo</option>@foreach($judges as $judge)<option value="{{ $judge->id }}" @selected((string)($filters['judge_id']??'')===(string)$judge->id)>{{ $judge->name }}</option>@endforeach</select></label><button type="button" class="filter-toggle" data-filter-toggle aria-expanded="false" title="Thêm bộ lọc"><i class="fa-solid fa-sliders"></i> Bộ lọc <sup>+</sup></button><button><i class="fa-solid fa-filter"></i> Lọc</button>@if(array_filter($filters))<a href="{{ route('admin.competitions.scoring.index',[$competition,'vong'=>$stage]) }}">Đặt lại</a>@endif
    <a class="scoring-export-link" href="{{ route('admin.competitions.scoring.export', ['competition' => $competition] + ($stage === 'chung-ket' ? ['vong' => $stage] : []) + $filters) }}"><i class="fa-solid fa-file-excel" aria-hidden="true"></i> Xuất Excel</a>
    <div class="filter-extra filter-extra-row"><label><span>Tỉnh/Thành phố</span><select name="province_id" data-project-filter-province><option value="">Tất cả tỉnh thành</option>@foreach($provinces as $province)<option value="{{ $province->id }}" @selected((string)($filters['province_id']??'')===(string)$province->id)>{{ $province->name }}</option>@endforeach</select></label><div class="scoring-institution-filter" data-project-filter-institution @if(!in_array($audienceGroups[$filters['audience_id'] ?? null] ?? null,['university','vocational'],true) || empty($filters['province_id'])) hidden @endif><span>Trường GDĐH/GDNN</span><details data-institution-picker><summary><span data-institution-label></span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></summary><div><label><span>Tìm trường</span><input type="search" data-institution-search placeholder="Nhập tên trường…"></label><label><span>Chọn trường</span><select name="institution_id"><option value="">Tất cả trường</option>@foreach($institutions as $institution)@if($institution->parent_id)<option value="{{ $institution->id }}" data-group="{{ $institution->quota_group }}" data-parent="{{ $institution->parent_id }}" @selected((string)($filters['institution_id']??'')===(string)$institution->id)>{{ $institution->name }}</option>@endif @endforeach</select></label></div></details></div>@unless($preview)<label><span>Sắp xếp theo điểm</span><select name="sort"><option value="">Mới nộp trước</option><option value="score_desc" @selected(($filters['sort']??'')==='score_desc')>Điểm cao → thấp</option><option value="score_asc" @selected(($filters['sort']??'')==='score_asc')>Điểm thấp → cao</option></select></label>@endunless</div>
</form>

@if(!$preview && ($pendingTransfers ?? 0) > 0)
<div class="slot-transfer-banner"><i class="fa-solid fa-right-left" aria-hidden="true"></i> Có <b>{{ $pendingTransfers }}</b> đề xuất chuyển suất giữa lĩnh vực của Hội đồng/Ban Giám khảo đang chờ duyệt. <a href="{{ route('admin.competitions.scoring.index', [$competition, 'che_do' => \App\Http\Controllers\Admin\CompetitionScoringController::PREVIEW]) }}#slot-transfers">Xem và duyệt</a></div>
@endif
@if($preview)
@php($selectedTotal = collect($summary)->sum('count'))
@php($capTotal = collect($summary)->every(fn ($item) => $item['cap'] !== null) ? collect($summary)->sum('cap') : null)
<section class="final-preview" aria-label="Tổng hợp danh sách dự kiến">
    <div class="final-preview__head">
        <div>
            <h2><i class="fa-solid fa-ranking-star" aria-hidden="true"></i> Danh sách dự kiến vào Chung kết</h2>
            <p>Xếp hạng theo khối và lĩnh vực trên điểm trung bình Vòng bán kết <b>đã chốt</b> (mọi phiếu chấm của dự án đã nộp và khóa). Dự án còn phiếu chưa nộp chưa được xét. Đây là danh sách dự kiến; quyết định chính thức thực hiện ở mục <a href="{{ route('admin.competitions.results.index', $competition) }}">Xét chọn Chung kết</a>.</p>
        </div>
        <span class="final-preview__total">{{ $selectedTotal }}{{ $capTotal !== null ? '/'.$capTotal : '' }} dự án</span>
    </div>
    <div class="final-preview__grid">
        @foreach($summary as $item)
        <article class="final-preview__card">
            <header><b>{{ $item['name'] }}</b><strong @class(['short' => $item['cap'] !== null && $item['count'] < $item['cap']])>{{ $item['count'] }}{{ $item['cap'] !== null ? '/'.$item['cap'] : '' }} suất</strong></header>
            <ul>@foreach($item['categories'] as $category)<li><span>{{ $category['name'] }}</span><span>{{ $category['count'] }}{{ $category['slots'] !== null ? '/'.$category['slots'] : '' }}<span style="font-weight:400;color:#98a2b3"> · {{ $category['pool'] }} đã chốt</span></span></li>@endforeach</ul>
            @if($item['pending'] > 0)<small><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i> {{ $item['pending'] }} dự án chưa chốt điểm, chưa được xét.</small>@endif
        </article>
        @endforeach
    </div>
    @if($canConfigure)
    <details class="final-preview__config" @if($errors->has('category_slots') || $errors->has('final_slots.*') || $errors->has('category_slots.*.*')) open @endif>
        <summary><i class="fa-solid fa-sliders" aria-hidden="true"></i> Cấu hình số suất theo khối và lĩnh vực (theo Thể lệ)</summary>
        <form method="post" action="{{ route('admin.competitions.results.settings', $competition) }}">
            @csrf @method('put')
            @include('admin.competitions.results._slots', ['audiences' => $competition->audiences, 'categories' => $competition->categories])
            <button type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Lưu số suất</button>
        </form>
    </details>
    @endif
    @include('admin.scoring._slot-transfers')
</section>
@endif

<section class="project-scoring-table"><table><thead><tr>@if($preview)<th>Hạng</th>@endif<th>ID dự án</th><th>Tiêu đề</th><th>Lĩnh vực</th><th>Đối tượng</th><th>Giám khảo và điểm chấm</th><th>Điểm trung bình</th></tr></thead><tbody>
@php($currentAudience = null)
@forelse($projects as $project)
@if($preview && $currentAudience !== $project->audience_id)@php($currentAudience = $project->audience_id)<tr class="preview-audience-row"><td colspan="7">{{ $audiences[$project->audience_id] ?? '—' }} · {{ $summary[$project->audience_id]['count'] ?? 0 }}{{ isset($summary[$project->audience_id]['cap']) ? '/'.$summary[$project->audience_id]['cap'] : '' }} suất</td></tr>@endif
@php($scoredValues = collect($projectJudges[$project->id]??[])->pluck('total_score')->filter(fn ($score) => $score !== null)->map(fn ($score) => (float) $score)) @php($scoreDifference = $scoredValues->count() >= 2 ? round($scoredValues->max() - $scoredValues->min(), 2) : 0) @php($hasScoreWarning = $scoreDifference >= 20)
<tr data-href="{{ route('admin.competitions.scoring.show',[$competition,$project->id,'vong'=>$stage]) }}" onclick="window.location=this.dataset.href">
    @if($preview)<td><span class="preview-rank"><b>{{ $project->preview_rank }}</b><small>Hạng {{ $project->category_rank }} lĩnh vực</small></span></td>@endif
    <td><a href="{{ route('admin.competitions.scoring.show',[$competition,$project->id,'vong'=>$stage]) }}">{{ $preview ? $project->id : $project->code }}</a></td>
    <td><b>{{ $project->title }}</b>@if($preview && $project->boundary_tie)<br><span class="preview-tie" title="Có dự án ngoài danh sách cùng khối đồng điểm — Ban Tổ chức cần xem xét"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Đồng điểm ở ranh giới suất</span>@endif</td>
    <td>{{ $categories[$project->category_id]??'—' }}</td><td>{{ $audiences[$project->audience_id]??'—' }}</td>
    <td @class(['score-difference-warning' => $hasScoreWarning])><div class="project-judge-chips">@forelse($projectJudges[$project->id]??[] as $judge)<span class="{{ $judge->total_score!==null?'has-score':'pending' }}"><b>{{ $judge->name }}</b><em>{{ $judge->total_score!==null?number_format((float)$judge->total_score,2,',','.').' điểm':'Chưa chấm' }}</em></span>@empty<em>Chưa phân công</em>@endforelse</div></td>
    <td><strong>{{ $project->average_score!==null?number_format((float)$project->average_score,2,',','.'):'—' }}</strong></td>
</tr>
@empty<tr><td colspan="{{ $preview ? 7 : 6 }}" class="scoring-empty"><i class="fa-solid fa-clipboard-check"></i><b>{{ $preview ? 'Chưa có dự án nào trong danh sách dự kiến' : 'Không tìm thấy dự án' }}</b><span>{{ $preview ? 'Danh sách chỉ gồm dự án đã chốt điểm (mọi phiếu chấm đã nộp). Hãy kiểm tra tiến độ chấm hoặc điều kiện lọc.' : 'Hãy thay đổi điều kiện lọc.' }}</span></td></tr>@endforelse
</tbody></table>@if(!$preview && $projects->hasPages())<div class="project-scoring-pagination">{{ $projects->links() }}</div>@endif</section>
@include('admin.competitions.projects.filter-script')
@include('admin.partials.collapsible-filters')
@endsection
