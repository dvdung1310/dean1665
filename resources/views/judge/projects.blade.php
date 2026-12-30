@extends('layouts.judge')
@section('title','Dự án được phân công')
@section('content')
<link rel="stylesheet" href="{{ asset('css/judge-project-filters.css') }}">
<div class="judge-portal-head"><div><span>CHẤM THI</span><h1>{{ isset($selectedCompetition)?$selectedCompetition->name:'Dự án được phân công' }}</h1><p>Danh sách dự án được ban tổ chức giao chấm tại {{ \App\Http\Controllers\JudgePortalController::STAGES[$stage]['round'] }}.@if($talentStage) <b>Bước 1:</b> chọn dự án vào Talent Pool. <b>Bước 2:</b> chấm điểm từng thành viên của dự án đã chọn.@endif</p></div><b>{{ $projects->count() }} dự án</b></div>
@php
    $stageUrl = fn ($key) => isset($selectedCompetition) ? route('judge.competition.projects', [$selectedCompetition, 'vong' => $key]) : route('judge.projects', ['vong' => $key]);
@endphp
@if(collect($stageCounts)->filter()->count() > 1)
<nav class="judge-stage-tabs" aria-label="Vòng chấm">
    @foreach(\App\Http\Controllers\JudgePortalController::STAGES as $key => $config)
        <a href="{{ $stageUrl($key) }}" @class(['active' => $stage === $key]) @if($stage === $key) aria-current="page" @endif>
            <i class="fa-solid {{ $key === 'chung-ket' ? 'fa-trophy' : 'fa-clipboard-check' }}" aria-hidden="true"></i>
            Chấm {{ Str::lower($config['label']) }} <span>{{ $stageCounts[$key] ?? 0 }}</span>
        </a>
    @endforeach
</nav>
<style>
.judge-stage-tabs{display:flex;gap:6px;margin:0 0 16px;padding:5px;border:1px solid #dbe3ed!important;border-radius:12px!important;background:#fff;width:max-content;max-width:100%;overflow:auto}
.judge-stage-tabs a{display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:8px!important;color:#475467;font-size:14px;font-weight:700;white-space:nowrap;text-decoration:none}
.judge-stage-tabs a:hover{background:#f4f7fc;color:#0b3d91}
.judge-stage-tabs a span{min-width:22px;padding:1px 7px;border-radius:999px!important;background:#eef2f6;color:#475467;font-size:12px;text-align:center}
.judge-stage-tabs a.active{background:#0b3d91;color:#fff}
.judge-stage-tabs a.active span{background:rgba(255,255,255,.2);color:#fff}
</style>
@endif
@if(!empty($slotTransferCompetitions) && $slotTransferCompetitions->isNotEmpty())
<section class="judge-panel-links" aria-label="Đề xuất chuyển suất">
    <h2><i class="fa-solid fa-right-left" aria-hidden="true"></i> Chuyển suất giữa lĩnh vực (THCS, THPT)</h2>
    <div>
    @foreach($slotTransferCompetitions as $transferCompetition)
        <a href="{{ route('judge.slot-transfers', $transferCompetition) }}"><b>Đề xuất chuyển suất</b><span>{{ $transferCompetition->name }}</span><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
    @endforeach
    </div>
</section>
@endif
@if(!empty($managedPanels) && $managedPanels->isNotEmpty())
<section class="judge-panel-links" aria-label="Tổ chấm thi tôi quản lý">
    <h2><i class="fa-solid fa-people-group" aria-hidden="true"></i> Điểm của tổ</h2>
    <div>
    @foreach($managedPanels as $managedPanel)
        <a href="{{ route('judge.panel', [$managedPanel->competition, $managedPanel->id]) }}"><b>{{ $managedPanel->name }}</b><span>{{ \App\Models\JudgePanelMember::ROLES[$managedPanel->members->first()?->role] ?? '' }} · {{ $managedPanel->competition->name }}</span><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
    @endforeach
    </div>
</section>
@endif
@if($projects->isNotEmpty())
@php($scoredCount = $projects->filter(fn ($project) => $project->judge_score !== null)->count())
<section class="judge-filter-card" data-judge-filters aria-labelledby="judge-filter-heading">
    <div class="judge-filter-card__header">
        <h2 id="judge-filter-heading"><i class="fa-solid fa-sliders" aria-hidden="true"></i> Lọc dự án</h2>
        <button class="judge-filter-card__toggle" type="button" data-judge-filter-toggle aria-expanded="true">Bộ lọc <i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button>
        <button class="judge-filter-card__reset" type="button" data-judge-filter-reset>
            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Đặt lại
        </button>
    </div>
    <div class="judge-filter-card__fields">
        <label class="judge-filter-card__search">Tìm dự án
            <span><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input type="search" placeholder="Nhập tên hoặc mã dự án" maxlength="120" data-judge-search></span>
        </label>
        <label>Lĩnh vực
            <select data-judge-category>
                <option value="">Tất cả lĩnh vực</option>
                @foreach($projects->pluck('category_name')->unique()->sort() as $category)
                    <option value="{{ $category }}">{{ $category }}</option>
                @endforeach
            </select>
        </label>
        <label>Đối tượng dự thi
            <select data-judge-audience>
                <option value="">Tất cả đối tượng</option>
                @foreach($projects->pluck('audience_name')->unique()->sort() as $audience)
                    <option value="{{ $audience }}">{{ $audience }}</option>
                @endforeach
            </select>
        </label>
        <label>Sắp xếp
            <select data-judge-sort>
                <option value="">Mặc định (điểm cao đến thấp)</option>
                <option value="newest">Nộp gần đây nhất</option>
                <option value="oldest">Nộp sớm nhất</option>
                <option value="name">Tên dự án A–Z</option>
                <option value="score-desc">Điểm thi cao đến thấp</option>
                <option value="score-asc">Điểm thi thấp đến cao</option>
            </select>
        </label>
    </div>
    <div class="judge-filter-card__footer">
        <div class="judge-filter-card__statuses" role="group" aria-label="Trạng thái chấm">
            <button type="button" data-judge-status="" aria-pressed="true">Tất cả <span>{{ $projects->count() }}</span></button>
            <button type="button" data-judge-status="pending" aria-pressed="false">Chưa chấm <span>{{ $projects->count() - $scoredCount }}</span></button>
            @if($talentStage)<button type="button" data-judge-status="picked" aria-pressed="false">Đã chọn Talent Pool <span>{{ $projects->where('talent_picked', true)->count() }}</span></button>@endif
            <button type="button" data-judge-status="scored" aria-pressed="false">Đã chấm <span>{{ $scoredCount }}</span></button>
        </div>
        <p data-judge-filter-count role="status">Hiển thị {{ $projects->count() }}/{{ $projects->count() }} dự án</p>
    </div>
</section>
@endif
@if($projects->isNotEmpty())
<div class="judge-project-table-wrap">
<table class="judge-project-table">
    <thead>
        <tr>
            <th class="col-index">STT</th>
            <th class="col-thumb"><span class="sr-only">Ảnh</span></th>
            <th>Dự án</th>
            <th>Lĩnh vực</th>
            <th>Đối tượng</th>
            <th class="col-date">Nộp lúc</th>
            <th class="col-status">Trạng thái</th>
            <th class="col-score"><button type="button" data-judge-score-sort title="Sắp xếp theo điểm">{{ $talentStage ? 'Điểm TB thành viên' : 'Điểm' }} <i class="fa-solid fa-sort" aria-hidden="true"></i></button></th>
            <th class="col-action"><span class="sr-only">Thao tác</span></th>
        </tr>
    </thead>
    <tbody data-judge-project-list>
    @foreach($projects as $project)
        @php($projectUrl = route('judge.show', [$project->competition, $project->route_slug, 'vong' => $project->stage]))
        <tr class="{{ $project->judge_score !== null ? 'is-scored' : 'is-pending' }}" id="du-an-{{ $project->competition->id }}-{{ $project->id }}" data-judge-project data-href="{{ $projectUrl }}" data-search="{{ Str::lower($project->code.' '.$project->title.' '.$project->competition->name) }}" data-category="{{ $project->category_name }}" data-audience="{{ $project->audience_name }}" data-title="{{ $project->title }}" data-submitted="{{ $project->submitted_at }}" data-score="{{ $project->judge_score ?? '' }}" data-score-status="{{ $project->judge_score !== null ? 'scored' : 'pending' }}{{ $project->talent_picked ? ' picked' : '' }}">
            <td class="col-index" data-judge-index>{{ $loop->iteration }}</td>
            <td class="col-thumb">@if($project->image_url)<img src="{{ $project->image_url }}" alt="" loading="lazy">@else<span><i class="fa-regular fa-image" aria-hidden="true"></i></span>@endif</td>
            <td class="col-title"><a href="{{ $projectUrl }}">{{ $project->title }}</a><small>{{ $project->code }}</small></td>
            <td>{{ $project->category_name }}</td>
            <td>{{ $project->audience_name }}</td>
            <td class="col-date">{{ $project->submitted_at ? \Carbon\Carbon::parse($project->submitted_at)->format('d/m/Y H:i') : '—' }}</td>
            @if($talentStage)
            <td class="col-status">
                @if($project->talent_scored)<span class="badge scored"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Đã chấm {{ $project->talent_scored }}/{{ $project->member_count }} thành viên</span>
                @elseif($project->talent_picked)<span class="badge picked"><i class="fa-solid fa-star" aria-hidden="true"></i> Đã chọn · chưa chấm</span>
                @elseif($project->talent_choice === false)<span class="badge declined"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Không chọn</span>
                @else<span class="badge pending"><i class="fa-regular fa-star" aria-hidden="true"></i> Chưa chọn</span>@endif
                @unless($project->talent_scored)@include('judge.talent-pick', ['competition' => $project->competition, 'slug' => $project->route_slug, 'choice' => $project->talent_choice, 'return' => 'list'])@endunless
            </td>
            @else
            <td class="col-status">@if($project->judge_score !== null)<span class="badge scored"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Đã chấm</span>@else<span class="badge pending"><i class="fa-regular fa-clock" aria-hidden="true"></i> Chưa chấm</span>@endif</td>
            @endif
            <td class="col-score">@if($project->judge_score !== null)<b>{{ number_format((float) $project->judge_score, 2, ',', '.') }}</b>@else<span>—</span>@endif</td>
            <td class="col-action"><a href="{{ $projectUrl }}" class="judge-project-table__action">{{ $project->judge_score !== null ? 'Xem / sửa' : ($talentStage && !$project->talent_picked ? 'Xem' : 'Chấm') }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
@else
<div class="judge-portal-empty"><i class="fa-regular fa-folder-open"></i><b>Chưa có dự án được phân công chấm {{ Str::lower(\App\Http\Controllers\JudgePortalController::STAGES[$stage]['label']) }}</b><p>Vui lòng liên hệ ban tổ chức.</p></div>
@endif
<div class="judge-filter-empty" data-judge-filter-empty hidden><i class="fa-solid fa-filter-circle-xmark"></i><b>Không tìm thấy dự án phù hợp</b><span>Hãy thử thay đổi điều kiện lọc.</span></div>
<script src="{{ asset('js/judge-project-filters.js').'?v='.filemtime(public_path('js/judge-project-filters.js')) }}" defer></script>
@endsection
