@extends('layouts.admin')
@section('title', 'Talent Pool · Điểm thành viên Chung kết')
@section('content')
@include('admin.competitions.results.styles')
@php
    $maxAll = array_sum(array_column($criteria, 'max'));
    $tabParam = \App\Http\Controllers\Admin\TalentPoolController::MEMBER_SCORES;
    $filtered = collect($filters)->except('muc')->filter(fn ($value) => filled($value))->isNotEmpty();
    $fmt = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
@endphp
<style>
.tm-filter input[type=search]{max-width:280px}.tm-filter select{max-width:220px}
.tm-stats{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px}
.tm-stats span{padding:7px 12px;border-radius:8px!important;background:#eef4fc;color:#344054;font-size:13px}.tm-stats b{color:#0b3d91}
.tm-table{width:100%;border-collapse:collapse;font-size:13px}
.tm-table th,.tm-table td{padding:9px 10px;border-bottom:1px solid #edf0f4;text-align:left;vertical-align:top}
.tm-table thead th{background:#f4f7fc;color:#344054;font-size:12px;white-space:nowrap}
.tm-table .num{text-align:center;white-space:nowrap}
.tm-table tr.tm-project td{background:#0b3d91;color:#fff;border-bottom:0}
.tm-table tr.tm-project b{font-size:14px}.tm-table tr.tm-project small{color:#dbe6f7;margin-left:6px}
.tm-table tr.is-eligible td{background:#f0fdf4}
.tm-table td small{display:block;color:#667085;font-size:12px;margin-top:2px}
.tm-judges{display:flex;flex-wrap:wrap;gap:4px;min-width:180px}
.tm-judges span{padding:2px 8px;border-radius:10px!important;font-size:11.5px;white-space:nowrap;background:#f2f4f7;color:#475467}
.tm-judges span.done{background:#e0ecff;color:#0b3d91}.tm-judges span.agree{background:#dcfce7;color:#166534}
.tm-total{color:#0b3d91;font-weight:800;font-size:14px}
.tm-muted{color:#98a2b3}
.talent-conditions{display:flex;flex-wrap:wrap;gap:4px}.talent-conditions span{padding:2px 7px;border-radius:10px!important;font-size:11px;font-weight:700;white-space:nowrap}
.talent-conditions .ok{background:#dcfce7;color:#166534}.talent-conditions .no{background:#fee4e2;color:#b42318}.talent-conditions .final{background:#0b3d91;color:#fff}
</style>
<div class="competition-project-head">
    <div>
        <h1>{{ $competition->name }}</h1>
        <p>Điểm cá nhân của mọi thành viên thuộc các dự án Vòng chung kết <a href="{{ route('admin.competitions.talent.index', [$competition, 'muc' => \App\Http\Controllers\Admin\TalentPoolController::PROJECTS]) }}">được giám khảo chọn vào Talent Pool</a>. Điểm mỗi tiêu chí là trung bình các giám khảo đã chấm thành viên đó.</p>
    </div>
    <a href="{{ route('admin.competitions.reports.index', $competition) }}"><i class="fa-solid fa-file-export"></i> Báo cáo & xuất file</a>
</div>
@include('admin.competitions.talent._tabs')

<section class="rs-card">
    <form class="rs-actions tm-filter" method="get" action="{{ route('admin.competitions.talent.index', $competition) }}">
        <input type="hidden" name="muc" value="{{ $tabParam }}">
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Mã, tên dự án hoặc thành viên" aria-label="Tìm kiếm">
        <select name="audience_id" aria-label="Đối tượng"><option value="">Tất cả đối tượng</option>@foreach($audiences as $id => $name)<option value="{{ $id }}" @selected((string) ($filters['audience_id'] ?? '') === (string) $id)>{{ $name }}</option>@endforeach</select>
        <select name="category_id" aria-label="Lĩnh vực"><option value="">Tất cả lĩnh vực</option>@foreach($categories as $id => $name)<option value="{{ $id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $id)>{{ $name }}</option>@endforeach</select>
        <select name="scored" aria-label="Tình trạng chấm">
            <option value="">Tất cả thành viên</option>
            <option value="yes" @selected(($filters['scored'] ?? '') === 'yes')>Đã có điểm</option>
            <option value="no" @selected(($filters['scored'] ?? '') === 'no')>Chưa có điểm</option>
            <option value="eligible" @selected(($filters['scored'] ?? '') === 'eligible')>Đủ điều kiện đề xuất</option>
        </select>
        <button class="rs-btn light" type="submit"><i class="fa-solid fa-filter"></i> Lọc</button>
        @if($filtered)<a class="rs-btn light" href="{{ route('admin.competitions.talent.index', [$competition, 'muc' => $tabParam]) }}">Đặt lại</a>@endif
    </form>

    <div class="tm-stats">
        <span>Dự án Talent Pool: <b>{{ $projectRows->count() }}</b>@if($projectRows->count() !== $finalistCount)/{{ $finalistCount }}@endif</span>
        <span>Thành viên: <b>{{ $memberCount }}</b></span>
        <span>Đã có điểm: <b>{{ $scoredCount }}</b></span>
        <span>Đủ điều kiện đề xuất: <b>{{ $eligibleCount }}</b></span>
        <span>Ngưỡng điểm: <b>{{ $fmt(\App\Services\TalentJudging::MIN_RATE * $maxAll) }}/{{ $fmt($maxAll) }}</b></span>
    </div>

    @if($projectRows->isEmpty())
        <p class="rs-empty">{{ $finalistCount ? 'Không có thành viên phù hợp bộ lọc.' : 'Chưa có dự án nào được giám khảo chọn vào Talent Pool.' }}</p>
    @else
    <div class="rs-table-wrap"><table class="tm-table">
        <thead><tr>
            <th>Thành viên</th>
            <th>Giám khảo chấm</th>
            @foreach($criteria as $i => $item)<th class="num" title="{{ $item['name'] }}">TC{{ $i + 1 }}<small>/{{ $fmt($item['max']) }}</small></th>@endforeach
            <th class="num">Điểm cá nhân<small>/{{ $fmt($maxAll) }}</small></th>
            <th class="num">Đồng ý / có mặt</th>
            <th>Kết quả xét</th>
        </tr></thead>
        <tbody>
        @foreach($projectRows as $project)
            @php
                $rows = $memberGroups[$project->id];
            @endphp
            <tr class="tm-project"><td colspan="{{ count($criteria) + 5 }}">
                <b>{{ $project->code }} · {{ $project->title }}</b>
                <small>{{ $project->audience }} · {{ $project->category }}@if($rows->first()->result) · {{ $rows->first()->result->panel }}@endif</small>
            </td></tr>
            @foreach($rows as $member)
                @php
                    $result = $member->result;
                @endphp
                <tr @class(['is-eligible' => $result?->eligible])>
                    <td><b>{{ $member->name }}</b><small>{{ $member->role === 'leader' ? 'Trưởng nhóm' : (($member->data['team_role'] ?? null) ?: 'Thành viên') }}@if($member->data['school'] ?? null) · {{ $member->data['school'] }}@endif</small></td>
                    <td><div class="tm-judges">
                        @forelse($member->judges as $judge)
                            @if($judge->total === null)
                                <span>{{ $judge->name }}: {{ $judge->choice === null ? 'chưa chọn dự án' : ($judge->choice ? 'chưa chấm' : 'không chọn dự án') }}</span>
                            @else
                                <span class="{{ $judge->agree ? 'agree' : 'done' }}">{{ $judge->name }}: <b>{{ $fmt($judge->total) }}</b>{{ $judge->agree ? ' ✓' : '' }}</span>
                            @endif
                        @empty
                            <span>Chưa phân công giám khảo</span>
                        @endforelse
                    </div></td>
                    @foreach($criteria as $i => $item)
                        <td class="num">{!! $result ? e($fmt($result->criteria[$i] ?? 0)) : '<span class="tm-muted">–</span>' !!}</td>
                    @endforeach
                    <td class="num">{!! $result ? '<span class="tm-total">'.e($fmt($result->average)).'</span>' : '<span class="tm-muted">Chưa có</span>' !!}</td>
                    <td class="num">{{ $result ? $result->agree.'/'.$result->present : '–' }}</td>
                    <td>@if($result)@include('admin.competitions.talent._conditions', ['item' => $result])@else<span class="tm-muted">Chưa được chấm</span>@endif</td>
                </tr>
            @endforeach
        @endforeach
        </tbody>
    </table></div>
    <p class="rs-hint">
        @foreach($criteria as $i => $item)<b>TC{{ $i + 1 }}</b>: {{ $item['name'] }}@if(!$loop->last) · @endif @endforeach
        · Dấu ✓ cạnh điểm giám khảo: giám khảo đồng ý đề xuất.
    </p>
    @endif
</section>
@endsection
