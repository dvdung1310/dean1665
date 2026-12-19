@extends('layouts.judge')
@section('title', 'Điểm của '.$panel->name)
@section('content')
@php
    $categoryIds = $panel->categoryIds();
    $audienceIds = $panel->audienceIds();
    $audienceText = $audienceIds ? collect($audienceIds)->map(fn ($id) => $audiences[$id] ?? null)->filter()->implode(', ') : 'Tất cả đối tượng';
    $categoryText = $categoryIds ? collect($categoryIds)->map(fn ($id) => $categories[$id] ?? null)->filter()->implode(', ') : 'Tất cả lĩnh vực';
    $fmt = fn ($value) => number_format((float) $value, 2, ',', '.');
    $unassignedCount = $projects->filter(fn ($project) => empty($assignments[$project->id] ?? []))->count();
@endphp
<a class="panel-score-back" href="{{ route('judge.competition.projects', $competition) }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Dự án được phân công</a>
<div class="judge-portal-head"><div><span>{{ mb_strtoupper($me->roleLabel()) }} · {{ mb_strtoupper($stageConfig['round']) }}</span><h1>Điểm của {{ $panel->name }}</h1><p>{{ $competition->name }} · Đối tượng: {{ $audienceText }} · Lĩnh vực: {{ $categoryText }}</p></div><b>{{ $projects->count() }} dự án</b></div>

<nav class="panel-stage-tabs" aria-label="Vòng chấm">
    @foreach(\App\Http\Controllers\JudgePortalController::STAGES as $key => $config)
        <a href="{{ route('judge.panel', [$competition, $panel, 'vong' => $key]) }}" @class(['active' => $stage === $key]) @if($stage === $key) aria-current="page" @endif><i class="fa-solid {{ $key === 'chung-ket' ? 'fa-trophy' : 'fa-clipboard-check' }}" aria-hidden="true"></i> {{ $config['round'] }}</a>
    @endforeach
</nav>

<section class="panel-members" aria-label="Điểm theo thành viên">
    @foreach($members as $member)
        @php $stat = $summary[(int) $member->judge_id]; @endphp
        <button type="button" class="panel-member" data-member-filter="{{ $member->judge_id }}" aria-pressed="false">
            <span class="panel-member__avatar">{{ Str::upper(Str::substr(Str::afterLast(trim($judgeNames[$member->judge_id]), ' '), 0, 1)) }}</span>
            <span class="panel-member__body">
                <b>{{ $judgeNames[$member->judge_id] }}</b>
                <small @class(['role-'.$member->role])>{{ $member->roleLabel() }}</small>
                <span class="panel-member__stats">
                    <span>Đã chấm <b>{{ $stat['scored'] }}/{{ $stat['assigned'] }}</b></span>
                    <span>TB <b>{{ $stat['average'] !== null ? $fmt($stat['average']) : '—' }}</b></span>
                </span>
                @if($stat['assigned'])<span class="panel-member__bar"><i style="width:{{ min(100, round($stat['scored'] / $stat['assigned'] * 100)) }}%"></i></span>@endif
            </span>
        </button>
    @endforeach
</section>

@if($projects->isEmpty())
    <div class="judge-portal-empty"><i class="fa-regular fa-folder-open"></i><b>Chưa có dự án ở {{ Str::lower($stageConfig['round']) }}</b><p>Chưa có dự án hợp lệ thuộc đối tượng, lĩnh vực của tổ ở vòng này.</p></div>
@else
<section class="panel-filters" data-panel-filters>
    <label class="panel-filters__search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input type="search" placeholder="Tìm tên hoặc mã dự án" data-panel-search></label>
    @if(count($categoryIds) !== 1)
        <select data-panel-category aria-label="Lĩnh vực"><option value="">Tất cả lĩnh vực</option>@foreach($projects->pluck('category_id')->unique() as $id)<option value="{{ $id }}">{{ $categories[$id] ?? '—' }}</option>@endforeach</select>
    @endif
    @if(count($audienceIds) !== 1)
        <select data-panel-audience aria-label="Đối tượng"><option value="">Tất cả đối tượng</option>@foreach($projects->pluck('audience_id')->unique() as $id)<option value="{{ $id }}">{{ $audiences[$id] ?? '—' }}</option>@endforeach</select>
    @endif
    <select data-panel-status aria-label="Trạng thái"><option value="">Tất cả trạng thái</option><option value="done">Đã chấm đủ</option><option value="pending">Còn thành viên chưa chấm</option><option value="unassigned">Chưa phân công thành viên tổ</option></select>
    <select data-panel-sort aria-label="Sắp xếp"><option value="">Sắp xếp: Tên dự án</option><option value="desc">Điểm cao → thấp</option><option value="asc">Điểm thấp → cao</option></select>
    <span class="panel-filters__count" data-panel-count>{{ $projects->count() }}/{{ $projects->count() }} dự án</span>
</section>

<div class="panel-score-wrap">
<table class="panel-score">
    <thead><tr>
        <th class="idx">STT</th><th>Dự án</th><th>Lĩnh vực</th>
        <th>Điểm giám khảo được phân công</th>
        <th class="num" data-panel-sort-head aria-sort="none"><button type="button" data-panel-sort-toggle title="Sắp xếp theo điểm trung bình">Trung bình <i class="fa-solid fa-sort" aria-hidden="true"></i></button></th>
    </tr></thead>
    <tbody data-panel-rows>
    @foreach($projects as $project)
        @php
            $projectScores = $scores[$project->id] ?? collect();
            $assigned = $assignments[$project->id] ?? [];
            $draftIds = $drafts[$project->id] ?? [];
            $given = $projectScores->filter(fn ($score) => $score !== null);
            // Chỉ hiện thành viên được phân công chấm dự án này (hoặc đã có phiếu điểm).
            $projectMembers = $members->filter(fn ($member) => in_array((int) $member->judge_id, $assigned, true) || $projectScores->has((int) $member->judge_id));
            $gap = $given->count() >= 2 ? round($given->max() - $given->min(), 2) : 0;
            $hasGap = $gap >= \App\Services\ProjectFlagScanner::SCORE_GAP;
            $status = !$assigned ? 'unassigned' : (collect($assigned)->every(fn ($id) => $projectScores->has($id)) ? 'done' : 'pending');
        @endphp
        <tr @class(['is-gap' => $hasGap]) data-panel-row data-search="{{ Str::lower($project->code.' '.$project->title) }}" data-category="{{ $project->category_id }}" data-audience="{{ $project->audience_id }}" data-status="{{ $status }}" data-average="{{ $given->isNotEmpty() ? round($given->avg(), 4) : '' }}" data-members=",{{ implode(',', $assigned) }},">
            <td class="idx" data-panel-index>{{ $loop->iteration }}</td>
            <td><b>{{ $project->title }}</b><small>{{ $project->code }} · {{ $audiences[$project->audience_id] ?? '' }}</small></td>
            <td>{{ $categories[$project->category_id] ?? '—' }}</td>
            <td>
                <div class="judge-scores">
                @forelse($projectMembers as $member)
                    @php $memberId = (int) $member->judge_id; @endphp
                    <div class="judge-score" data-member-col="{{ $memberId }}">
                        <span>{{ $judgeNames[$memberId] }}<small>{{ $member->roleLabel() }}</small></span>
                        @if($projectScores->has($memberId))
                            <b class="score">{{ $fmt($projectScores[$memberId]) }}</b>
                        @else
                            <span @class(['tag', 'draft' => in_array($memberId, $draftIds, true), 'pending' => !in_array($memberId, $draftIds, true)])>{{ in_array($memberId, $draftIds, true) ? 'Đang nháp' : 'Chưa chấm' }}</span>
                        @endif
                    </div>
                @empty
                    <span class="na">Chưa phân công</span>
                @endforelse
                </div>
                @if($hasGap)<small class="gap-note"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Chênh lệch {{ $fmt($gap) }} điểm</small>@endif
            </td>
            <td class="num avg">{{ $given->isNotEmpty() ? $fmt($given->avg()) : '—' }}@if($given->isNotEmpty() && count($assigned) > $given->count())<small>{{ $given->count() }}/{{ count($assigned) }} GK</small>@endif</td>
        </tr>
    @endforeach
    </tbody>
</table>
<p class="panel-filter-empty" data-panel-empty hidden>Không có dự án phù hợp bộ lọc.</p>
</div>
<p class="panel-score-note"><b>Chưa chấm</b>: được phân công nhưng chưa nộp phiếu · <b>Đang nháp</b>: đã lưu nháp, chưa nộp · <b>Nền đỏ</b>: điểm các giám khảo chênh nhau từ {{ \App\Services\ProjectFlagScanner::SCORE_GAP }} điểm trở lên{{ $unassignedCount ? ' · '.$unassignedCount.' dự án chưa phân công thành viên tổ' : '' }}. Điểm tính ở {{ $stageConfig['round'] }}, chỉ gồm phiếu đã nộp.</p>
@endif

<style>
.judge-portal-head>b{white-space:nowrap;flex:none}
.panel-score-back{display:inline-flex;align-items:center;gap:6px;margin:0 0 12px;color:#0b3d91;font-size:13px;font-weight:600}
.panel-stage-tabs{display:flex;gap:6px;margin:0 0 16px;padding:5px;border:1px solid #dbe3ed!important;border-radius:12px!important;background:#fff;width:max-content;max-width:100%;overflow:auto}
.panel-stage-tabs a{display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:8px!important;color:#475467;font-size:14px;font-weight:700;white-space:nowrap;text-decoration:none}
.panel-stage-tabs a:hover{background:#f4f7fc;color:#0b3d91}
.panel-stage-tabs a.active{background:#0b3d91;color:#fff}
.panel-members{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:12px;margin:0 0 16px}
.panel-member{display:flex;gap:12px;align-items:flex-start;padding:14px;border:1px solid #dbe3ed!important;border-radius:12px!important;background:#fff;text-align:left;cursor:pointer;min-width:0}
.panel-member:hover{border-color:#9fb3d1!important}
.panel-member[aria-pressed=true]{border-color:#0b3d91!important;box-shadow:0 0 0 3px #dbe6f7;background:#f8faff}
.panel-member__avatar{flex:none;display:grid;place-items:center;width:40px;height:40px;border-radius:50%!important;background:#e8eef8;color:#0b3d91;font-weight:800}
.panel-member__body{display:grid;gap:3px;min-width:0;flex:1}
.panel-member__body>b{color:#101828;font-size:14px;overflow-wrap:anywhere}
.panel-member__body>small{width:max-content;padding:1px 8px;border-radius:999px!important;background:#f2f4f7;color:#475467;font-size:11.5px;font-weight:700}
.panel-member__body>small.role-leader{background:#fef0c7;color:#b54708}
.panel-member__body>small.role-deputy{background:#dbe6f7;color:#0b3d91}
.panel-member__stats{display:flex;gap:14px;margin-top:4px;color:#667085;font-size:12.5px}
.panel-member__stats b{color:#101828}
.panel-member__bar{display:block;height:5px;margin-top:4px;border-radius:999px!important;background:#eef2f6;overflow:hidden}
.panel-member__bar i{display:block;height:100%;background:#12b76a}
.panel-filters{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin:0 0 12px;padding:12px;border:1px solid #dbe3ed!important;border-radius:12px!important;background:#fff}
.panel-filters__search{flex:1 1 240px;display:flex;align-items:center;gap:8px;padding:0 12px;border:1px solid #d0d5dd!important;border-radius:8px!important;color:#98a2b3}
.panel-filters__search input{flex:1;min-width:0;height:38px;border:0!important;outline:none;background:transparent;font:inherit;color:#101828}
.panel-filters select{height:40px;padding:0 10px;border:1px solid #d0d5dd!important;border-radius:8px!important;background:#fff;font:inherit;font-size:13.5px;color:#344054}
.panel-filters__count{margin-left:auto;color:#667085;font-size:13px}
.panel-score-wrap{overflow-x:auto;border:1px solid #dbe3ed!important;border-radius:12px!important;background:#fff}
.panel-score{width:100%;min-width:720px;border-collapse:collapse;font-size:13.5px}
.panel-score th{padding:7px 10px;background:#f6f8fb;border-bottom:1px solid #dbe3ed;color:#475467;font-size:12px;text-align:left;white-space:nowrap}
.panel-score th small{display:block;font-weight:500;color:#667085}
.panel-score th button{display:inline-flex;align-items:center;gap:6px;padding:0;border:0;background:transparent;color:inherit;font:inherit;text-transform:inherit;letter-spacing:inherit;cursor:pointer}
.panel-score th button:hover,.panel-score th:not([aria-sort=none]) button{color:#0b3d91}
.panel-score td{padding:5px 10px;border-bottom:1px solid #eef1f5;line-height:1.35;vertical-align:middle}
.panel-score tbody tr:last-of-type td{border-bottom:0}
.panel-score tbody tr:hover td{background:#fafbfd}
.panel-score td small{display:block;margin:0;color:#667085;font-size:12px;line-height:1.35}
.panel-score .idx{width:48px;text-align:center;color:#667085}
.panel-score .num{text-align:center;white-space:nowrap}
.panel-score .score{color:#101828}
.panel-score .avg{font-weight:800;color:#0b3d91}
.panel-score .avg small{font-weight:500}
.panel-score .na{color:#98a2b3}
.panel-score .judge-scores{display:grid;gap:0;min-width:230px;max-width:340px}
.panel-score .judge-score{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:2px 6px;border-radius:6px!important}
.panel-score .judge-score small{display:inline;margin-left:6px}
.panel-score .judge-score .tag,.panel-score .judge-score .score{flex:none;white-space:nowrap}
.panel-score tbody tr.is-gap td,.panel-score tbody tr.is-gap:hover td{background:#fee4e2}
.panel-score td .gap-note{margin:1px 6px 0;color:#b42318;font-weight:700}
.panel-score .tag{display:inline-block;padding:1px 8px;border-radius:999px!important;font-size:11.5px;font-weight:700}
.panel-score .tag.pending{background:#fffaeb;color:#b54708}
.panel-score .tag.draft{background:#eff8ff;color:#175cd3}
.panel-score [data-member-col].is-focus{background:#dbe6f7;color:#0b3d91}
.panel-filter-empty{margin:0;padding:24px;text-align:center;color:#667085}
.panel-score-note{margin:10px 0 0;color:#667085;font-size:12.5px;line-height:1.6}
.panel-score-note b{color:#344054}
</style>
<script>
(() => {
    const rows = [...document.querySelectorAll('[data-panel-row]')];
    if (!rows.length) return;
    const $ = selector => document.querySelector(selector);
    const search = $('[data-panel-search]'), category = $('[data-panel-category]'), audience = $('[data-panel-audience]'), status = $('[data-panel-status]');
    const count = $('[data-panel-count]'), empty = $('[data-panel-empty]');
    const memberButtons = [...document.querySelectorAll('[data-member-filter]')];
    let member = '';
    const sort = $('[data-panel-sort]'), sortHead = $('[data-panel-sort-head]'), body = $('[data-panel-rows]');
    const original = [...rows];
    // Xếp theo điểm trung bình; dự án chưa có điểm luôn ở cuối, bằng điểm thì giữ thứ tự tên.
    const applySort = () => {
        const direction = sort.value === 'asc' ? 1 : -1;
        const ordered = !sort.value ? original : [...original].sort((a, b) => {
            const x = a.dataset.average, y = b.dataset.average;
            if (x === '' || y === '') return (x === '') - (y === '');
            return (Number(x) - Number(y)) * direction;
        });
        rows.splice(0, rows.length, ...ordered);
        body.append(...rows);
        sortHead.setAttribute('aria-sort', { asc: 'ascending', desc: 'descending' }[sort.value] || 'none');
        sortHead.querySelector('i').className = 'fa-solid ' + ({ asc: 'fa-sort-up', desc: 'fa-sort-down' }[sort.value] || 'fa-sort');
        apply();
    };
    const normalize = value => (value || '').toLocaleLowerCase('vi').normalize('NFD').replace(/\p{M}/gu, '').replace(/đ/g, 'd');
    const apply = () => {
        const words = normalize(search?.value).split(/\s+/).filter(Boolean);
        let shown = 0;
        rows.forEach(row => {
            const visible = words.every(word => normalize(row.dataset.search).includes(word))
                && (!category?.value || row.dataset.category === category.value)
                && (!audience?.value || row.dataset.audience === audience.value)
                && (!status?.value || row.dataset.status === status.value)
                && (!member || row.dataset.members.includes(',' + member + ','));
            row.hidden = !visible;
            if (visible) row.querySelector('[data-panel-index]').textContent = ++shown;
        });
        count.textContent = shown + '/' + rows.length + ' dự án';
        empty.hidden = shown > 0;
        document.querySelectorAll('[data-member-col]').forEach(cell => cell.classList.toggle('is-focus', !!member && cell.dataset.memberCol === member));
    };
    [search, category, audience, status].forEach(input => input?.addEventListener('input', apply));
    sort.addEventListener('change', applySort);
    $('[data-panel-sort-toggle]').addEventListener('click', () => {
        sort.value = { '': 'desc', desc: 'asc', asc: '' }[sort.value];
        applySort();
    });
    memberButtons.forEach(button => button.addEventListener('click', () => {
        member = member === button.dataset.memberFilter ? '' : button.dataset.memberFilter;
        memberButtons.forEach(other => other.setAttribute('aria-pressed', String(other.dataset.memberFilter === member)));
        apply();
    }));
})();
</script>
@endsection
