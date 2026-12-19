@extends('layouts.admin')
@section('title','Tổng quan')
@section('content')
@php
    $viewer = auth()->user();
    $canCreate = $viewer->hasPermission('competitions.create') || $viewer->hasPermission('submissions.rounds.manage');
    $n = fn ($value) => number_format((float) $value, 0, ',', '.');
    $pct = fn ($part, $whole) => $whole ? round($part / $whole * 100) : 0;
    $weekDelta = $summary->week - $summary->previous_week;
    $dailyMax = max(1, $daily->max('count'));
    $dailyTotal = $daily->sum('count');
    $peak = $daily->sortByDesc('count')->first();
    $axisMax = (int) (ceil($dailyMax / 2) * 2) ?: 2;
    $reviewStatus = [
        'valid' => ['Hợp lệ', '#12b76a', 'fa-circle-check'],
        'supplement' => ['Yêu cầu bổ sung', '#f79009', 'fa-file-circle-plus'],
        'invalid' => ['Không hợp lệ', '#f04438', 'fa-circle-xmark'],
        'pending' => ['Chờ thẩm định', '#d0d5dd', 'fa-hourglass-half'],
    ];
    $reviewCounts = $summary->reviews + ['pending' => $summary->pending_review];
    $reviewTotal = array_sum($reviewCounts);
    $funnel = [
        ['Đã nộp hồ sơ', $summary->submitted, 'Hồ sơ đã gửi (không tính bản nháp)'],
        ['Đã thẩm định', $summary->reviewed, 'Có kết luận thẩm định'],
        ['Hợp lệ', $summary->valid, 'Đủ điều kiện dự thi'],
        ['Vào bán kết', $summary->semifinal, 'Đang ở vòng bán kết'],
        ['Vào chung kết', $summary->final, 'Đang ở vòng chung kết'],
    ];
    $funnelMax = max(1, $summary->submitted);
    $topCategories = $categories->take(6);
    $otherCategories = $categories->slice(6)->sum('count');
    $categoryMax = max(1, $topCategories->max('count') ?? 1, $otherCategories);
@endphp

<div class="db-head">
    <div>
        <span>TRUNG TÂM ĐIỀU HÀNH</span>
        <h1>Tổng quan website</h1>
        <p>Số liệu cuộc thi, hồ sơ, chấm thi và nội dung website · Cập nhật lúc {{ now()->format('H:i d/m/Y') }}</p>
    </div>
    <div class="db-head-actions">
        @if($viewer->hasPermission('news.create'))<a class="ghost" href="{{ route('admin.posts.create') }}"><i class="fa-solid fa-pen-nib"></i> Viết bài</a>@endif
        @if($viewer->canListCompetitions())<a href="{{ route('admin.competitions.index') }}"><i class="fa-solid fa-trophy"></i> Quản lý cuộc thi</a>@endif
    </div>
</div>

{{-- Chỉ số chính --}}
@php $kpiCount = 3 + (int) $summary->can_see_scores + (int) (bool) $news + (int) (bool) $contacts; @endphp
<section class="db-kpis" style="--kpis:{{ $kpiCount }}">
    <article>
        <header><i class="fa-solid fa-folder-open"></i><span>Hồ sơ đã nộp</span></header>
        <b>{{ $n($summary->submitted) }}</b>
        <small>
            @if($weekDelta > 0)<em class="up"><i class="fa-solid fa-arrow-trend-up"></i> +{{ $weekDelta }}</em>
            @elseif($weekDelta < 0)<em class="down"><i class="fa-solid fa-arrow-trend-down"></i> {{ $weekDelta }}</em>
            @else<em class="flat">±0</em>@endif
            {{ $summary->week }} hồ sơ trong 7 ngày qua
        </small>
    </article>
    <article>
        <header><i class="fa-solid fa-clipboard-check"></i><span>Hợp lệ</span></header>
        <b>{{ $n($summary->valid) }}</b>
        <small>{{ $pct($summary->valid, $summary->reviewed) }}% hồ sơ đã thẩm định · {{ $n($summary->pending_review) }} chờ thẩm định</small>
    </article>
    <article>
        <header><i class="fa-solid fa-layer-group"></i><span>Bán kết / Chung kết</span></header>
        <b>{{ $n($summary->semifinal) }}<span class="db-kpi-sep">/</span>{{ $n($summary->final) }}</b>
        <small>dự án đang ở vòng bán kết / chung kết</small>
    </article>
    @if($summary->can_see_scores)
    <article>
        <header><i class="fa-solid fa-star-half-stroke"></i><span>Tiến độ chấm bán kết</span></header>
        <b>{{ $summary->progress }}%</b>
        <div class="db-meter" role="img" aria-label="Đã chấm {{ $summary->scored }} trên {{ $summary->assignments }} lượt"><i style="width:{{ $summary->progress }}%"></i></div>
        <small>{{ $n($summary->scored) }}/{{ $n($summary->assignments) }} lượt chấm · {{ $n($summary->judges) }} giám khảo</small>
    </article>
    @endif
    @if($news)
    <article>
        <header><i class="fa-regular fa-newspaper"></i><span>Bài viết đang hiện</span></header>
        <b>{{ $n($news->visible) }}</b>
        <small>{{ $n($news->views) }} lượt xem · {{ $news->month }} bài mới trong 30 ngày</small>
    </article>
    @endif
    @if($contacts)
    <article @class(['attention' => $contacts->new > 0])>
        <header><i class="fa-regular fa-envelope"></i><span>Liên hệ chưa đọc</span></header>
        <b>{{ $n($contacts->new) }}</b>
        <small>{{ $contacts->week }} liên hệ mới trong 7 ngày</small>
    </article>
    @endif
</section>

@if($competitions->isNotEmpty())
{{-- Hồ sơ theo thời gian + hành trình hồ sơ --}}
<section class="db-row db-row-main">
    <article class="db-card">
        <header class="db-card-head">
            <div><h2>Hồ sơ nộp 30 ngày qua</h2><p>@if($dailyTotal){{ $n($dailyTotal) }} hồ sơ · cao nhất {{ $peak->count }} hồ sơ ngày {{ $peak->date->format('d/m') }}@else Chưa có hồ sơ nộp trong 30 ngày qua @endif</p></div>
        </header>
        <div class="db-columns" data-tip-host>
            <div class="db-columns-grid" aria-hidden="true">
                <span style="bottom:100%"><em>{{ $axisMax }}</em></span>
                <span style="bottom:50%"><em>{{ $axisMax / 2 }}</em></span>
                <span style="bottom:0"><em>0</em></span>
            </div>
            <div class="db-columns-bars">
                @foreach($daily as $day)
                    <div class="db-col" tabindex="0" data-tip="<b>{{ $day->count }}</b> hồ sơ · {{ $day->date->translatedFormat('l, d/m') }}" aria-label="{{ $day->date->format('d/m') }}: {{ $day->count }} hồ sơ">
                        <i @class(['zero' => !$day->count]) style="height:{{ $day->count ? max(2, $day->count / $axisMax * 100) : 0 }}%"></i>
                    </div>
                @endforeach
            </div>
            <div class="db-columns-x" aria-hidden="true">
                @foreach($daily as $day)<span>{{ ($loop->index % 5 === 0 || $loop->last) ? $day->date->format('d/m') : '' }}</span>@endforeach
            </div>
        </div>
        <details class="db-table-toggle">
            <summary>Xem bảng số liệu</summary>
            <table><thead><tr><th>Ngày</th><th>Hồ sơ</th></tr></thead><tbody>@foreach($daily->reverse() as $day)<tr><td>{{ $day->date->format('d/m/Y') }}</td><td>{{ $day->count }}</td></tr>@endforeach</tbody></table>
        </details>
    </article>

    <article class="db-card">
        <header class="db-card-head"><div><h2>Hành trình hồ sơ</h2><p>Từ lúc nộp đến vòng chung kết</p></div></header>
        <ol class="db-funnel">
            @foreach($funnel as [$label, $value, $hint])
                <li title="{{ $hint }}">
                    <div><span>{{ $label }}</span><b>{{ $n($value) }}</b></div>
                    <div class="db-bar"><i style="width:{{ $value ? max(1.5, $value / $funnelMax * 100) : 0 }}%"></i></div>
                    @if(!$loop->first)<small>{{ $pct($value, $summary->submitted) }}% hồ sơ đã nộp</small>@endif
                </li>
            @endforeach
        </ol>
        @if($summary->drafts > 0)<p class="db-note"><i class="fa-regular fa-file-lines"></i> {{ $n($summary->drafts) }} hồ sơ đang soạn, chưa nộp</p>@endif
    </article>
</section>

{{-- Thẩm định, chấm thi, lĩnh vực --}}
<section class="db-row db-row-3">
    <article class="db-card">
        <header class="db-card-head"><div><h2>Kết quả thẩm định</h2><p>{{ $n($reviewTotal) }} hồ sơ đã nộp</p></div></header>
        @if($reviewTotal)
            <div class="db-segments" role="img" aria-label="@foreach($reviewStatus as $key => [$label])@if($reviewCounts[$key] ?? 0){{ $label }} {{ $reviewCounts[$key] }}; @endif @endforeach">
                @foreach($reviewStatus as $key => [$label, $color])
                    @if($reviewCounts[$key] ?? 0)<i style="flex:{{ $reviewCounts[$key] }};background:{{ $color }}" data-tip="<b>{{ $reviewCounts[$key] }}</b> {{ $label }} · {{ $pct($reviewCounts[$key], $reviewTotal) }}%" tabindex="0"></i>@endif
                @endforeach
            </div>
        @endif
        <ul class="db-legend">
            @foreach($reviewStatus as $key => [$label, $color, $icon])
                <li><span class="dot" style="background:{{ $color }}"></span><span>{{ $label }}</span><b>{{ $n($reviewCounts[$key] ?? 0) }}</b><em>{{ $pct($reviewCounts[$key] ?? 0, $reviewTotal) }}%</em></li>
            @endforeach
        </ul>
    </article>

    @if($summary->can_see_scores)
    <article class="db-card">
        <header class="db-card-head"><div><h2>Tiến độ chấm thi</h2><p>Lượt phân công (dự án × giám khảo) đã có điểm</p></div></header>
        @foreach([['Vòng bán kết', $summary->scored, $summary->assignments, $summary->progress], ['Vòng chung kết', $summary->final_scored, $summary->final_assignments, $summary->final_progress]] as [$label, $done, $total, $progress])
            <div class="db-progress">
                <div><span>{{ $label }}</span><b>{{ $total ? $progress.'%' : '—' }}</b></div>
                <div class="db-meter big"><i @class(['done' => $total && $progress >= 100]) style="width:{{ $progress }}%"></i></div>
                <small>{{ $total ? $n($done).'/'.$n($total).' lượt đã chấm · còn '.$n($total - $done) : 'Chưa phân công chấm' }}</small>
            </div>
        @endforeach
    </article>
    @endif

    <article class="db-card">
        <header class="db-card-head"><div><h2>Hồ sơ theo lĩnh vực</h2><p>{{ $categories->count() }} lĩnh vực có hồ sơ</p></div></header>
        @if($topCategories->isEmpty())
            <p class="db-empty-inline">Chưa có hồ sơ nào được nộp.</p>
        @else
            <ul class="db-hbars">
                @foreach($topCategories as $category)
                    <li><div><span title="{{ $category->name }}">{{ $category->name }}</span><b>{{ $n($category->count) }}</b></div><div class="db-bar"><i style="width:{{ $category->count / $categoryMax * 100 }}%"></i></div></li>
                @endforeach
                @if($otherCategories)
                    <li class="other"><div><span>Lĩnh vực khác</span><b>{{ $n($otherCategories) }}</b></div><div class="db-bar"><i style="width:{{ $otherCategories / $categoryMax * 100 }}%"></i></div></li>
                @endif
            </ul>
        @endif
    </article>
</section>
@endif

{{-- Từng cuộc thi --}}
<div class="dashboard-section-title"><div><h2>Tổng quan các cuộc thi</h2><p>Số liệu được tổng hợp trực tiếp từ từng cuộc thi.</p></div><span>{{ $summary->competitions }} cuộc thi · {{ $summary->active }} đang hoạt động</span></div>
<section class="dashboard-competition-grid">
@forelse($competitions as $item)
<article class="dashboard-competition-card"><header>@if($item->competition->image)<img src="{{ $item->competition->image->url }}" alt="">@else<div class="competition-placeholder"><i class="fa-solid fa-award"></i></div>@endif<div><span class="{{ $item->competition->is_active?'active':'inactive' }}">{{ $item->competition->is_active?'Đang hoạt động':'Tạm ẩn' }}</span><h3>{{ $item->competition->name }}</h3><small><i class="fa-regular fa-calendar"></i> {{ $item->competition->submission_starts_at?->format('d/m/Y') }} — {{ $item->competition->submission_ends_at?->format('d/m/Y') }}</small></div></header>
@if($item->ready)<div class="dashboard-competition-numbers"><span><b>{{ $item->visible }}</b><small>Hồ sơ</small></span><span><b>{{ $item->reviews['valid'] ?? 0 }}</b><small>Hợp lệ</small></span><span><b>{{ $item->semifinal }}</b><small>Bán kết</small></span><span><b>{{ $item->final }}</b><small>Chung kết</small></span></div>@if($item->canSeeScores)<div class="dashboard-progress"><div><span>Tiến độ chấm bán kết</span><b>{{ $item->progress }}%</b></div><div class="progress-track"><i style="width:{{ $item->progress }}%"></i></div><small>{{ $item->scored }}/{{ $item->assignments }} lượt phân công đã có điểm · {{ $item->judges }} giám khảo @if($item->average!==null) · Điểm TB {{ number_format($item->average,2,',','.') }} @endif</small></div>@endif @if($item->latest_project)<p class="dashboard-latest"><i class="fa-regular fa-clock"></i><span>Mới nhất: <b>{{ Str::limit($item->latest_project->title,55) }}</b></span></p>@endif @else<p class="dashboard-not-ready"><i class="fa-solid fa-triangle-exclamation"></i> Dữ liệu cuộc thi chưa được khởi tạo đầy đủ.</p>@endif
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

{{-- Nội dung website --}}
@if($news || $contacts || $content || $accounts)
<div class="dashboard-section-title"><div><h2>Nội dung website</h2><p>Tin tức, liên hệ, thư viện và tài khoản.</p></div></div>
<section class="db-row db-row-content">
    @if($news)
    <article class="db-card">
        <header class="db-card-head"><div><h2>Tin tức & Sự kiện</h2><p>{{ $n($news->views) }} lượt xem toàn bộ bài viết</p></div><a href="{{ route('admin.posts.index') }}">Tất cả bài <i class="fa-solid fa-arrow-right"></i></a></header>
        <div class="db-mini-stats">
            <a href="{{ route('admin.posts.index', ['status' => 'published']) }}"><b>{{ $n($news->visible) }}</b><span>Đang hiện</span></a>
            <a href="{{ route('admin.posts.index', ['status' => 'scheduled']) }}"><b>{{ $n($news->scheduled) }}</b><span>Hẹn giờ</span></a>
            <a href="{{ route('admin.posts.index', ['status' => 'draft']) }}"><b>{{ $n($news->drafts) }}</b><span>Bản nháp</span></a>
            <a href="{{ route('admin.posts.index', ['status' => 'expired']) }}"><b>{{ $n($news->expired) }}</b><span>Hết hạn</span></a>
        </div>
        <h3 class="db-sub">Xem nhiều nhất</h3>
        @if($news->top->isEmpty())
            <p class="db-empty-inline">Chưa có bài viết đang hiện.</p>
        @else
            @php $topViews = max(1, $news->top->max('views')); @endphp
            <ol class="db-rank">
                @foreach($news->top as $post)
                    <li><span class="idx">{{ $loop->iteration }}</span><div><a href="{{ route('news.show', $post->slug) }}" target="_blank" rel="noopener">{{ $post->title }}</a><div class="db-bar thin"><i style="width:{{ $post->views / $topViews * 100 }}%"></i></div></div><b>{{ $n($post->views) }}</b></li>
                @endforeach
            </ol>
        @endif
    </article>
    @endif

    @if($contacts)
    <article class="db-card">
        <header class="db-card-head"><div><h2>Liên hệ</h2><p>{{ $n($contacts->new + $contacts->read + $contacts->replied) }} liên hệ đã nhận</p></div><a href="{{ route('admin.contact-messages.index') }}">Hộp thư <i class="fa-solid fa-arrow-right"></i></a></header>
        <div class="db-mini-stats three">
            <a href="{{ route('admin.contact-messages.index', ['status' => 'new']) }}" @class(['hot' => $contacts->new])><b>{{ $n($contacts->new) }}</b><span>Chưa đọc</span></a>
            <a href="{{ route('admin.contact-messages.index', ['status' => 'read']) }}"><b>{{ $n($contacts->read) }}</b><span>Đã đọc</span></a>
            <a href="{{ route('admin.contact-messages.index', ['status' => 'replied']) }}"><b>{{ $n($contacts->replied) }}</b><span>Đã phản hồi</span></a>
        </div>
        <h3 class="db-sub">Chưa đọc gần đây</h3>
        @forelse($contacts->latest as $message)
            <a class="db-message" href="{{ route('admin.contact-messages.show', $message) }}"><span class="avatar">{{ Str::upper(Str::substr(Str::afterLast(trim($message->name), ' '), 0, 1)) }}</span><div><b>{{ $message->name }}</b><small>{{ Str::limit($message->title ?: $message->subject ?: 'Không có tiêu đề', 48) }}</small></div><time>{{ $message->created_at?->diffForHumans() }}</time></a>
        @empty
            <p class="db-empty-inline"><i class="fa-solid fa-check"></i> Đã đọc hết liên hệ.</p>
        @endforelse
    </article>
    @endif

    @if($content || $accounts)
    <article class="db-card">
        <header class="db-card-head"><div><h2>Thư viện & tài khoản</h2><p>Nội dung và người dùng hệ thống</p></div></header>
        <ul class="db-list">
            @foreach($content as $row)
                <li><i class="{{ $row['icon'] }}"></i><div><span>{{ $row['label'] }}</span>@if($row['note'])<small>{{ $row['note'] }}</small>@endif</div><b>@if($row['url'])<a href="{{ $row['url'] }}">{{ $n($row['value']) }}</a>@else{{ $n($row['value']) }}@endif</b></li>
            @endforeach
            @foreach($accounts as $row)
                <li><i class="{{ $row['icon'] }}"></i><div><span>{{ $row['label'] }}</span></div><b>{{ $n($row['value']) }}</b></li>
            @endforeach
        </ul>
    </article>
    @endif
</section>
@endif

<div class="db-tip" data-tip role="tooltip" hidden></div>

<style>
.db-head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;margin:0 0 18px}
.db-head>div>span{color:#f37322;font-size:12px;font-weight:800;letter-spacing:.08em}
.db-head h1{margin:4px 0;color:#101828;font-size:26px;font-weight:800}
.db-head p{margin:0;color:#667085;font-size:13.5px}
.db-head-actions{display:flex;gap:10px;flex-wrap:wrap}
.db-head-actions a{display:inline-flex;align-items:center;gap:8px;height:40px;padding:0 16px;border:1px solid #0b3d91!important;border-radius:10px!important;background:#0b3d91;color:#fff;font-size:14px;font-weight:700;text-decoration:none}
.db-head-actions a.ghost{background:#fff;color:#0b3d91}
.db-kpis{display:grid;grid-template-columns:repeat(var(--kpis),minmax(0,1fr));gap:14px;margin:0 0 18px}
@media(max-width:1280px){.db-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:720px){.db-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
.db-kpis article{display:grid;gap:6px;align-content:start;padding:16px 18px;border:1px solid #e4e7ec!important;border-radius:14px!important;background:#fff;box-shadow:0 1px 2px rgba(16,24,40,.04);min-width:0}
.db-kpis article.attention{border-color:#fedf89!important;background:#fffcf5}
.db-kpis header{display:flex;align-items:center;gap:8px;color:#475467;font-size:13px;font-weight:700}
.db-kpis header i{display:grid;place-items:center;width:30px;height:30px;border-radius:9px!important;background:#eef4ff;color:#0b3d91;font-size:13px}
.db-kpis article.attention header i{background:#fef0c7;color:#b54708}
.db-kpis b{color:#101828;font-size:28px;font-weight:800;line-height:1.1;font-variant-numeric:tabular-nums}
.db-kpi-sep{margin:0 6px;color:#d0d5dd;font-weight:500}
.db-kpis small{color:#667085;font-size:12.5px;line-height:1.45}
.db-kpis em{display:inline-flex;align-items:center;gap:4px;margin-right:4px;padding:1px 7px;border-radius:999px!important;font-style:normal;font-weight:700;font-size:12px}
.db-kpis em.up{background:#ecfdf3;color:#027a48}
.db-kpis em.down{background:#fef3f2;color:#b42318}
.db-kpis em.flat{background:#f2f4f7;color:#475467}
.db-meter{height:6px;border-radius:999px!important;background:#eaecf0;overflow:hidden}
.db-meter.big{height:10px}
.db-meter i{display:block;height:100%;border-radius:999px!important;background:#0b3d91}
.db-meter i.done{background:#12b76a}
.db-row{display:grid;gap:16px;margin:0 0 18px}
.db-row-main{grid-template-columns:minmax(0,1.7fr) minmax(0,1fr)}
.db-row-3{grid-template-columns:repeat(auto-fit,minmax(280px,1fr))}
.db-row-content{grid-template-columns:repeat(auto-fit,minmax(300px,1fr))}
.db-card{display:grid;grid-template-columns:minmax(0,1fr);gap:14px;align-content:start;padding:18px 20px;border:1px solid #e4e7ec!important;border-radius:14px!important;background:#fff;box-shadow:0 1px 2px rgba(16,24,40,.04);min-width:0}
.db-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}
.db-card-head h2{margin:0;color:#101828;font-size:15.5px;font-weight:800}
.db-card-head p{margin:3px 0 0;color:#667085;font-size:12.5px}
.db-card-head>a{flex:none;color:#0b3d91;font-size:13px;font-weight:700;text-decoration:none;white-space:nowrap}
.db-sub{margin:4px 0 0;color:#475467;font-size:12px;font-weight:800;letter-spacing:.04em;text-transform:uppercase}
.db-columns{position:relative;display:grid;grid-template-columns:28px 1fr;grid-template-rows:200px auto;column-gap:8px}
.db-columns-grid{position:relative;grid-column:1/3;grid-row:1}
.db-columns-grid span{position:absolute;left:36px;right:0;border-top:1px dashed #eaecf0}
.db-columns-grid span:last-child{border-top:1px solid #d0d5dd}
.db-columns-grid em{position:absolute;left:-36px;top:-8px;width:28px;color:#98a2b3;font-size:11px;font-style:normal;text-align:right;font-variant-numeric:tabular-nums}
.db-columns-bars{grid-column:2;grid-row:1;display:flex;align-items:flex-end;gap:2px;height:100%;position:relative}
.db-col{flex:1;display:flex;align-items:flex-end;height:100%;min-width:0;cursor:default;outline:none}
.db-col i{display:block;width:100%;max-width:24px;margin:0 auto;border-radius:4px 4px 0 0!important;background:#0b3d91;transition:background .1s}
.db-col:hover i,.db-col:focus-visible i{background:#f37322}
.db-col:hover,.db-col:focus-visible{background:linear-gradient(#f4f7fc,#f4f7fc)}
.db-columns-x{grid-column:2;display:flex;gap:2px;margin-top:6px}
.db-columns-x span{flex:1;min-width:0;color:#98a2b3;font-size:11px;white-space:nowrap;overflow:visible;font-variant-numeric:tabular-nums}
.db-table-toggle summary{color:#667085;font-size:12.5px;font-weight:600;cursor:pointer}
.db-table-toggle table{width:100%;max-width:320px;margin-top:8px;border-collapse:collapse;font-size:12.5px}
.db-table-toggle td,.db-table-toggle th{padding:4px 8px;border-bottom:1px solid #f2f4f7;text-align:left}
.db-funnel{display:grid;gap:12px;margin:0;padding:0;list-style:none}
.db-funnel li{display:grid;gap:5px}
.db-funnel li>div:first-child,.db-hbars li>div:first-child,.db-progress>div:first-child{display:flex;justify-content:space-between;gap:10px;color:#344054;font-size:13.5px;font-weight:600}
.db-funnel b,.db-hbars b,.db-progress b{color:#101828;font-variant-numeric:tabular-nums}
.db-funnel small{color:#98a2b3;font-size:11.5px}
.db-bar{height:10px;border-radius:0 4px 4px 0!important;background:#f2f4f7;overflow:hidden}
.db-bar.thin{height:5px;margin-top:5px}
.db-bar i{display:block;height:100%;border-radius:0 4px 4px 0!important;background:#0b3d91}
.db-funnel li:nth-child(n+4) .db-bar i{background:#f37322}
.db-note{margin:0;color:#667085;font-size:12.5px}
.db-segments{display:flex;gap:2px;height:16px;border-radius:6px!important;overflow:hidden}
.db-segments i{min-width:4px;outline:none}
.db-segments i:hover,.db-segments i:focus-visible{filter:brightness(.9)}
.db-legend{display:grid;gap:8px;margin:0;padding:0;list-style:none}
.db-legend li{display:grid;grid-template-columns:12px minmax(0,1fr) auto 44px;align-items:center;gap:10px;color:#344054;font-size:13.5px}
.db-legend .dot{width:10px;height:10px;border-radius:3px!important}
.db-legend b{color:#101828;font-variant-numeric:tabular-nums}
.db-legend em{color:#98a2b3;font-style:normal;font-size:12.5px;text-align:right;font-variant-numeric:tabular-nums}
.db-progress{display:grid;gap:6px}
.db-progress small{color:#667085;font-size:12.5px}
.db-hbars{display:grid;grid-template-columns:minmax(0,1fr);gap:11px;margin:0;padding:0;list-style:none}
.db-hbars li{display:grid;grid-template-columns:minmax(0,1fr);gap:5px}
.db-hbars span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.db-hbars li.other .db-bar i{background:#98a2b3}
.db-empty-inline{margin:0;color:#98a2b3;font-size:13px}
.db-mini-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}
.db-mini-stats.three{grid-template-columns:repeat(3,minmax(0,1fr))}
.db-mini-stats a{display:grid;gap:2px;padding:10px;border:1px solid #eaecf0!important;border-radius:10px!important;background:#f9fafb;text-align:center;text-decoration:none}
.db-mini-stats a:hover{border-color:#9fb3d1!important;background:#f4f7fc}
.db-mini-stats a.hot{border-color:#fedf89!important;background:#fffaeb}
.db-mini-stats b{color:#101828;font-size:20px;font-variant-numeric:tabular-nums}
.db-mini-stats span{color:#667085;font-size:12px}
.db-rank{display:grid;grid-template-columns:minmax(0,1fr);gap:10px;margin:0;padding:0;list-style:none}
.db-rank li{display:grid;grid-template-columns:24px minmax(0,1fr) auto;gap:10px;align-items:center}
.db-rank .idx{display:grid;place-items:center;width:24px;height:24px;border-radius:7px!important;background:#f2f4f7;color:#475467;font-size:12px;font-weight:800}
.db-rank li:first-child .idx{background:#fef0c7;color:#b54708}
.db-rank a{display:block;color:#101828;font-size:13.5px;font-weight:600;text-decoration:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.db-rank a:hover{color:#0b3d91}
.db-rank b{color:#475467;font-size:13px;font-variant-numeric:tabular-nums}
.db-message{display:grid;grid-template-columns:34px minmax(0,1fr) auto;gap:10px;align-items:center;padding:8px;border-radius:10px!important;text-decoration:none}
.db-message:hover{background:#f9fafb}
.db-message .avatar{display:grid;place-items:center;width:34px;height:34px;border-radius:50%!important;background:#eef4ff;color:#0b3d91;font-weight:800}
.db-message b{display:block;color:#101828;font-size:13.5px}
.db-message small{display:block;color:#667085;font-size:12.5px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.db-message div{min-width:0}
.db-message time{color:#98a2b3;font-size:12px;white-space:nowrap}
.db-list{display:grid;margin:0;padding:0;list-style:none}
.db-list li{display:grid;grid-template-columns:34px minmax(0,1fr) auto;gap:12px;align-items:center;padding:10px 0;border-bottom:1px solid #f2f4f7}
.db-list li:last-child{border-bottom:0}
.db-list i{display:grid;place-items:center;width:34px;height:34px;border-radius:10px!important;background:#f4f7fc;color:#0b3d91}
.db-list span{color:#344054;font-size:13.5px;font-weight:600}
.db-list small{display:block;color:#98a2b3;font-size:12px}
.db-list b{color:#101828;font-size:18px;font-variant-numeric:tabular-nums}
.db-list b a{color:inherit;text-decoration:none}
.db-tip{position:fixed;z-index:1000;padding:7px 10px;border-radius:8px!important;background:#101828;color:#fff;font-size:12.5px;pointer-events:none;white-space:nowrap;box-shadow:0 8px 20px rgba(16,24,40,.2);transform:translate(-50%,calc(-100% - 10px))}
.db-tip b{font-size:13.5px}
@media(max-width:1100px){.db-row-main{grid-template-columns:1fr}}
@media(max-width:640px){.db-head{flex-direction:column;align-items:flex-start}.db-mini-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
<script>
(() => {
    const tip = document.querySelector('[data-tip][role=tooltip]');
    if (!tip) return;
    const show = el => {
        const rect = el.getBoundingClientRect();
        tip.innerHTML = el.dataset.tip;
        tip.hidden = false;
        tip.style.left = (rect.left + rect.width / 2) + 'px';
        tip.style.top = rect.top + 'px';
    };
    document.querySelectorAll('.db-col[data-tip], .db-segments [data-tip]').forEach(el => {
        el.addEventListener('mouseenter', () => show(el));
        el.addEventListener('focus', () => show(el));
        ['mouseleave', 'blur'].forEach(type => el.addEventListener(type, () => { tip.hidden = true; }));
    });
})();
</script>
@endsection
