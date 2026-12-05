@extends('layouts.admin')
@section('title', 'Thống kê cuộc thi')
@section('content')
@php
    $url = fn (array $query = []) => route('admin.competitions.statistics', ['competition' => $competition] + $query);
    $dimensions = [
        'current_round_id' => ['Vòng thi', $rounds],
        'category_id' => ['Lĩnh vực', $categories],
        'audience_id' => ['Đối tượng', $audiences],
        'status' => ['Trạng thái', $statuses],
    ];
    $withoutDates = Illuminate\Support\Arr::except($filters, ['period', 'from', 'to']);
    $formatCount = fn ($number) => number_format($number, 0, ',', '.');
    $dateLabel = match (true) {
        $from !== null && $to !== null => $from->format('d/m/Y').' – '.$to->format('d/m/Y'),
        $from !== null => 'Từ '.$from->format('d/m/Y'),
        $to !== null => 'Đến '.$to->format('d/m/Y'),
        default => null,
    };
@endphp

<div class="competition-stats">
    <div class="competition-stats-heading">
        <div>
            <h2>{{ $competition->name }}</h2>
            <p>Theo dõi hồ sơ, phân bổ dự án và tiến độ chấm thi.</p>
        </div>
        @if(auth()->user()->canOpenCompetitionSection($competition, 'projects'))
        <a class="competition-stats-link" href="{{ route('admin.competitions.projects.index', $competition) }}">
            <i class="fa-solid fa-list" aria-hidden="true"></i> Danh sách dự án
        </a>
        @endif
    </div>

    <section class="competition-stats-panel" aria-labelledby="competition-filter-title">
        <div class="competition-stats-panel-head">
            <h3 id="competition-filter-title"><i class="fa-solid fa-sliders" aria-hidden="true"></i> Bộ lọc</h3>
            <nav class="competition-stats-presets" aria-label="Khoảng thời gian nộp">
                <a href="{{ $url($withoutDates) }}" @if(!$dateLabel) aria-current="true" @endif>Toàn thời gian</a>
                @foreach([7, 30, 90] as $days)
                    <a href="{{ $url($withoutDates + ['period' => $days]) }}" @if((int) ($filters['period'] ?? 0) === $days) aria-current="true" @endif>{{ $days }} ngày qua</a>
                @endforeach
            </nav>
        </div>
        <form class="competition-stats-filters" method="get" action="{{ $url() }}">
            @foreach($dimensions as $key => [$label, $options])
                <label>{{ $label }}
                    <select name="{{ $key }}">
                        <option value="">Tất cả</option>
                        @foreach($options as $value => $option)
                            <option value="{{ $value }}" @selected((string) ($filters[$key] ?? '') === (string) $value)>{{ $option }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <label>Nộp từ ngày
                <input type="date" name="from" value="{{ $from?->toDateString() }}">
            </label>
            <label>Nộp đến ngày
                <input type="date" name="to" value="{{ $to?->toDateString() }}">
            </label>
            <div class="competition-stats-filter-actions">
                <button type="submit" class="competition-stats-link is-primary">Áp dụng</button>
                @if($filters)
                    <a href="{{ $url() }}">Đặt lại</a>
                @endif
            </div>
        </form>
        @if($filters)
            <div class="competition-stats-chips" aria-label="Bộ lọc đang áp dụng">
                @foreach($dimensions as $key => [$label, $options])
                    @if(isset($filters[$key]))
                        <a href="{{ $url(Illuminate\Support\Arr::except($filters, [$key])) }}" aria-label="Bỏ lọc {{ $label }}: {{ $options[$filters[$key]] }}">
                            {{ $options[$filters[$key]] }} <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </a>
                    @endif
                @endforeach
                @if($dateLabel)
                    <a href="{{ $url($withoutDates) }}" aria-label="Bỏ lọc theo ngày nộp">
                        {{ $dateLabel }} <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </a>
                @endif
            </div>
        @endif
    </section>

    <div class="competition-stats-kpis" aria-label="Số liệu hồ sơ">
        <article class="competition-stats-panel competition-stats-kpi is-total">
            <span><i class="fa-regular fa-folder-open" aria-hidden="true"></i> Tổng hồ sơ</span>
            <strong data-stat-count="total">{{ $formatCount($total) }}</strong>
            <small>{{ $filters ? 'Khớp bộ lọc' : 'Trong cuộc thi' }}</small>
        </article>
        @foreach(['submitted' => 'fa-circle-check', 'hidden' => 'fa-eye-slash', 'draft' => 'fa-file-lines'] as $status => $icon)
            <a class="competition-stats-panel competition-stats-kpi" href="{{ $url(array_replace($filters, ['status' => $status])) }}">
                <span><i class="fa-regular {{ $icon }}" aria-hidden="true"></i> {{ $statuses[$status] }}</span>
                <strong data-stat-count="{{ $status }}">{{ $formatCount($statusCounts[$status] ?? 0) }}</strong>
                <small>{{ $total ? round(($statusCounts[$status] ?? 0) / $total * 100).'%' : '0%' }} số hồ sơ</small>
            </a>
        @endforeach
        @if($scored !== null)
            <article class="competition-stats-panel competition-stats-kpi">
                <span><i class="fa-regular fa-star" aria-hidden="true"></i> Đã có điểm</span>
                <strong data-stat-count="scored">{{ $formatCount($scored) }}</strong>
                <small>{{ $total ? round($scored / $total * 100).'%' : '0%' }} số hồ sơ có ít nhất một điểm</small>
            </article>
        @endif
    </div>

    @if(!$total)
        <section class="competition-stats-panel competition-stats-empty">
            <i class="fa-regular fa-chart-bar" aria-hidden="true"></i>
            <h3>{{ !$ready ? 'Chưa có dữ liệu thống kê' : ($filters ? 'Không có hồ sơ khớp bộ lọc' : 'Cuộc thi chưa có hồ sơ') }}</h3>
            @if($filters)
                <a href="{{ $url() }}">Xóa bộ lọc</a>
            @endif
        </section>
    @else
        <section class="competition-stats-panel" aria-labelledby="competition-timeline-title">
            <div class="competition-stats-panel-head">
                <h3 id="competition-timeline-title">Hồ sơ theo thời gian nộp</h3>
                @if($timeline->isNotEmpty())
                    <span class="competition-stats-unit">{{ $formatCount($timeline->sum('count')) }} hồ sơ có ngày nộp</span>
                @endif
            </div>
            @if($timeline->isNotEmpty())
                @php($peak = $timeline->max('count'))
                <div class="competition-stats-chart-scroll">
                    <ol class="competition-stats-timeline" style="--chart-columns: {{ $timeline->count() }}">
                        @foreach($timeline as $bucket)
                            <li title="{{ $bucket['range'] }}" aria-label="{{ $bucket['range'] }}: {{ $formatCount($bucket['count']) }} hồ sơ">
                                <div class="competition-stats-column" style="--bar-height: {{ round($bucket['count'] / $peak * 100) }}%">
                                    <span aria-hidden="true">{{ $formatCount($bucket['count']) }}</span>
                                </div>
                                <time aria-hidden="true">{{ $bucket['label'] }}</time>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @else
                <p class="competition-stats-unit">Các hồ sơ trong bộ lọc chưa có ngày nộp.</p>
            @endif
        </section>

        <div class="competition-stats-breakdowns">
            @foreach(['category_id' => ['Theo lĩnh vực', $byCategory], 'current_round_id' => ['Theo vòng thi', $byRound]] as $key => [$title, $rows])
                <section class="competition-stats-panel" aria-label="{{ $title }}">
                    <div class="competition-stats-panel-head">
                        <h3>{{ $title }}</h3>
                        <span class="competition-stats-unit">Hồ sơ</span>
                    </div>
                    <ul class="competition-stats-distribution">
                        @foreach($rows as $row)
                            @php($share = round($row['count'] / $total * 100, 1))
                            <li>
                                <div class="competition-stats-distribution-label">
                                    @if($row['id'] !== null)
                                        <a href="{{ $url(array_replace($filters, [$key => $row['id']])) }}" title="Lọc theo {{ $row['label'] }}">{{ $row['label'] }}</a>
                                    @else
                                        <span>{{ $row['label'] }}</span>
                                    @endif
                                    <span><b>{{ $formatCount($row['count']) }}</b> · {{ number_format($share, 1, ',', '.') }}%</span>
                                </div>
                                <div class="competition-stats-track" aria-hidden="true"><span style="width: {{ $share }}%"></span></div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif
</div>
@endsection
