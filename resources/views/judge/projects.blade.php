@extends('layouts.judge')
@section('title','Dự án được phân công')
@section('content')
<link rel="stylesheet" href="{{ asset('css/judge-project-filters.css') }}">
<div class="judge-portal-head"><div><span>CHẤM THI</span><h1>{{ isset($selectedCompetition)?$selectedCompetition->name:'Dự án được phân công' }}</h1><p>Danh sách dự án được ban tổ chức giao chấm tại Vòng bán kết.</p></div><b>{{ $projects->count() }} dự án</b></div>
@if($projects->isNotEmpty())
@php($scoredCount = $projects->filter(fn ($project) => $project->judge_score !== null)->count())
<section class="judge-filter-card" data-judge-filters aria-labelledby="judge-filter-heading">
    <div class="judge-filter-card__header">
        <h2 id="judge-filter-heading"><i class="fa-solid fa-sliders" aria-hidden="true"></i> Lọc dự án</h2>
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
            <th class="col-score"><button type="button" data-judge-score-sort title="Sắp xếp theo điểm">Điểm <i class="fa-solid fa-sort" aria-hidden="true"></i></button></th>
            <th class="col-action"><span class="sr-only">Thao tác</span></th>
        </tr>
    </thead>
    <tbody data-judge-project-list>
    @foreach($projects as $project)
        @php($projectUrl = route('judge.show', [$project->competition, $project->route_slug]))
        <tr class="{{ $project->judge_score !== null ? 'is-scored' : 'is-pending' }}" data-judge-project data-href="{{ $projectUrl }}" data-search="{{ Str::lower($project->code.' '.$project->title.' '.$project->competition->name) }}" data-category="{{ $project->category_name }}" data-audience="{{ $project->audience_name }}" data-title="{{ $project->title }}" data-submitted="{{ $project->submitted_at }}" data-score="{{ $project->judge_score ?? '' }}" data-score-status="{{ $project->judge_score !== null ? 'scored' : 'pending' }}">
            <td class="col-index" data-judge-index>{{ $loop->iteration }}</td>
            <td class="col-thumb">@if($project->image_url)<img src="{{ $project->image_url }}" alt="" loading="lazy">@else<span><i class="fa-regular fa-image" aria-hidden="true"></i></span>@endif</td>
            <td class="col-title"><a href="{{ $projectUrl }}">{{ $project->title }}</a><small>{{ $project->code }}</small></td>
            <td>{{ $project->category_name }}</td>
            <td>{{ $project->audience_name }}</td>
            <td class="col-date">{{ $project->submitted_at ? \Carbon\Carbon::parse($project->submitted_at)->format('d/m/Y H:i') : '—' }}</td>
            <td class="col-status">@if($project->judge_score !== null)<span class="badge scored"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Đã chấm</span>@else<span class="badge pending"><i class="fa-regular fa-clock" aria-hidden="true"></i> Chưa chấm</span>@endif</td>
            <td class="col-score">@if($project->judge_score !== null)<b>{{ number_format((float) $project->judge_score, 2, ',', '.') }}</b>@else<span>—</span>@endif</td>
            <td class="col-action"><a href="{{ $projectUrl }}" class="judge-project-table__action">{{ $project->judge_score !== null ? 'Xem / sửa' : 'Chấm' }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>
@else
<div class="judge-portal-empty"><i class="fa-regular fa-folder-open"></i><b>Chưa có dự án được phân công</b><p>Vui lòng liên hệ ban tổ chức.</p></div>
@endif
<div class="judge-filter-empty" data-judge-filter-empty hidden><i class="fa-solid fa-filter-circle-xmark"></i><b>Không tìm thấy dự án phù hợp</b><span>Hãy thử thay đổi điều kiện lọc.</span></div>
<script src="{{ asset('js/judge-project-filters.js') }}" defer></script>
@endsection
