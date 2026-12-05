@extends('layouts.admin')
@section('title','Tổng quan')
@section('content')
@php
    $viewer = auth()->user();
    $showScores = $competitions->contains('canSeeScores', true);
    $canCreate = $viewer->hasPermission('competitions.create') || $viewer->hasPermission('submissions.rounds.manage');
@endphp
<div class="dashboard-heading"><div><span>TRUNG TÂM ĐIỀU HÀNH</span><h1>Tổng quan các cuộc thi</h1><p>Theo dõi dự án, cán bộ chấm thi và tiến độ chấm điểm trong các cuộc thi được cấp quyền.</p></div>@if($viewer->canListCompetitions())<a href="{{ route('admin.competitions.index') }}"><i class="fa-solid fa-trophy"></i> Quản lý cuộc thi</a>@endif</div>
<section class="dashboard-kpis"><article class="orange"><i class="fa-solid fa-trophy"></i><div><b>{{ number_format($summary->competitions) }}</b><span>Cuộc thi</span><small>{{ $summary->active }} đang hoạt động</small></div></article><article class="blue"><i class="fa-solid fa-folder-open"></i><div><b>{{ number_format($summary->projects) }}</b><span>Tổng dự án</span><small>{{ $summary->semifinal }} dự án vào bán kết</small></div></article>@if($showScores)<article class="green"><i class="fa-solid fa-user-check"></i><div><b>{{ number_format($summary->judges) }}</b><span>Cán bộ chấm thi</span><small>{{ $summary->assignments }} lượt phân công</small></div></article><article class="purple"><i class="fa-solid fa-chart-line"></i><div><b>{{ $summary->progress }}%</b><span>Tiến độ chấm</span><small>{{ $summary->scored }}/{{ $summary->assignments }} lượt đã chấm</small></div></article>@endif</section>
<div class="dashboard-section-title"><div><h2>Hoạt động theo cuộc thi</h2><p>Số liệu được tổng hợp trực tiếp từ từng cuộc thi.</p></div><span>{{ $competitions->count() }} cuộc thi</span></div>
<section class="dashboard-competition-grid">
@forelse($competitions as $item)
<article class="dashboard-competition-card"><header>@if($item->competition->image)<img src="{{ $item->competition->image->url }}" alt="">@else<div class="competition-placeholder"><i class="fa-solid fa-award"></i></div>@endif<div><span class="{{ $item->competition->is_active?'active':'inactive' }}">{{ $item->competition->is_active?'Đang hoạt động':'Tạm ẩn' }}</span><h3>{{ $item->competition->name }}</h3><small><i class="fa-regular fa-calendar"></i> {{ $item->competition->submission_starts_at?->format('d/m/Y') }} — {{ $item->competition->submission_ends_at?->format('d/m/Y') }}</small></div></header>
@if($item->ready)<div class="dashboard-competition-numbers"><span><b>{{ $item->projects }}</b><small>Dự án</small></span><span><b>{{ $item->semifinal }}</b><small>Bán kết</small></span>@if($item->canSeeScores)<span><b>{{ $item->judges }}</b><small>Giám khảo</small></span>@endif<span><b>{{ $item->rounds }}</b><small>Vòng thi</small></span></div>@if($item->canSeeScores)<div class="dashboard-progress"><div><span>Tiến độ chấm bán kết</span><b>{{ $item->progress }}%</b></div><div class="progress-track"><i style="width:{{ $item->progress }}%"></i></div><small>{{ $item->scored }}/{{ $item->assignments }} lượt phân công đã có điểm @if($item->average!==null) · Điểm TB {{ number_format($item->average,2,',','.') }} @endif</small></div>@endif @if($item->latest_project)<p class="dashboard-latest"><i class="fa-regular fa-clock"></i><span>Mới nhất: <b>{{ Str::limit($item->latest_project->title,55) }}</b></span></p>@endif @else<p class="dashboard-not-ready"><i class="fa-solid fa-triangle-exclamation"></i> Dữ liệu cuộc thi chưa được khởi tạo đầy đủ.</p>@endif
<footer>
    @if($viewer->canOpenCompetitionSection($item->competition, 'projects'))
        <a href="{{ route('admin.competitions.projects.index', $item->competition) }}"><i class="fa-solid fa-folder-tree"></i> Dự án</a>
    @endif
    @if($item->canSeeScores)
        <a href="{{ route('admin.competitions.scoring.index', $item->competition) }}"><i class="fa-solid fa-clipboard-check"></i> Chấm điểm</a>
    @endif
    <a href="{{ route('admin.competitions.statistics', $item->competition) }}">Thống kê <i class="fa-solid fa-arrow-right"></i></a>
</footer></article>
@empty<div class="dashboard-empty"><i class="fa-solid fa-trophy"></i><b>Chưa có số liệu cuộc thi để hiển thị</b>@if($canCreate)<a href="{{ route('admin.competitions.create') }}">Tạo cuộc thi</a>@endif</div>@endforelse
</section>
<section class="dashboard-secondary">@if(auth()->user()->hasPermission('news.view'))<a href="{{ route('admin.posts.index') }}"><i class="fa-regular fa-newspaper"></i><div><b>{{ number_format($posts) }}</b><span>Bài viết website</span></div><i class="fa-solid fa-arrow-right"></i></a>@endif @if(collect(['media.manage','news.create','news.edit','honors.manage','videos.manage'])->contains(fn($p)=>auth()->user()->hasPermission($p)))<a href="{{ route('admin.media.index') }}"><i class="fa-regular fa-image"></i><div><b>{{ number_format($media) }}</b><span>Tệp trong thư viện</span></div><i class="fa-solid fa-arrow-right"></i></a>@endif</section>
@endsection
