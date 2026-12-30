@extends('layouts.admin')
@section('title', 'Talent Pool · Dự án Chung kết')
@section('content')
@include('admin.competitions.results.styles')
@php
    $stages = \App\Http\Controllers\JudgePortalController::scoresProjects('chung-ket') ? ['semi' => 'Điểm bán kết', 'final' => 'Điểm chung kết'] : ['semi' => 'Điểm bán kết'];
    $fmt = fn ($value) => $value === null ? '–' : number_format((float) $value, 2, ',', '.');
@endphp
<style>
.tp-filters{display:flex;flex-wrap:wrap;align-items:flex-end;gap:10px;margin:0 0 12px}
.tp-filters>.rs-field{flex:1 1 150px;max-width:260px}.tp-filters>.tp-search{flex:2 1 260px;max-width:none}.tp-filters>.tp-short{flex:0 1 120px}
.tp-multi{position:relative}
.tp-multi>summary{display:flex;align-items:center;justify-content:space-between;gap:8px;box-sizing:border-box;height:36px;padding:0 10px;border:1px solid #9eabbc!important;border-radius:6px!important;background:#fff;color:#344054;font-size:13px;font-weight:400;cursor:pointer;list-style:none}
.tp-multi>summary::-webkit-details-marker{display:none}
.tp-multi>summary span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.tp-multi>summary i{font-size:9px}
.tp-multi.is-active>summary{border-color:#0b3d91!important;color:#0b3d91;font-weight:700}
.tp-multi>div{position:absolute;z-index:20;top:calc(100% + 4px);left:0;box-sizing:border-box;width:min(320px,calc(100vw - 60px));max-height:290px;overflow-y:auto;padding:6px;border:1px solid #cfd9e6!important;border-radius:8px!important;background:#fff;box-shadow:0 12px 30px #1018282e}
.tp-multi label{display:flex;align-items:center;gap:9px;padding:7px 8px;border-radius:6px;font-size:13px;font-weight:500;cursor:pointer}.tp-multi label:hover{background:#f0f5fc}
.tp-multi label:first-child{color:#0b3d91;font-weight:800}
.rs-card input[type=checkbox]{flex:none;width:17px;height:17px;margin:0;accent-color:#0b3d91;cursor:pointer}
.tp-chips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 12px}
.tp-chips button{height:32px;padding:0 13px;border:1px solid #d0d9e6!important;border-radius:999px!important;background:#fff;color:#475467;font-size:13px;font-weight:700;cursor:pointer}
.tp-chips button.active{border-color:#0b3d91!important;background:#0b3d91;color:#fff}
.tp-bar{position:sticky;top:0;z-index:10;display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0 0 10px;padding:9px 12px;border-radius:8px!important;background:#eef4fc;color:#344054;font-size:13px}
.tp-bar>span{flex:1 1 220px}
.tp-table td{vertical-align:middle!important}
.tp-table th:first-child{min-width:240px}
.tp-table tr.is-selected td{background:#f0fdf4}
.tp-table tr[hidden]{display:none!important}
.tp-off{color:#98a2b3}
.tp-judges{display:grid;gap:3px;margin:5px 0 0;padding:0;list-style:none;color:#667085;font-size:12.5px;white-space:nowrap}.tp-judges li{display:grid;grid-template-columns:18px minmax(0,1fr) auto;align-items:center;gap:6px;padding:3px 0;color:#344054}.tp-judges li span{white-space:normal}.tp-judges i{font-size:15px;color:#98a2b3}
.tp-judges em{padding:1px 8px;border-radius:999px!important;background:#fffaeb;color:#b54708;font-size:11.5px;font-style:normal;font-weight:700}
.tp-judges .yes i{color:#12b76a}.tp-judges .yes em{background:#dcfce7;color:#067647}.tp-judges .no i{color:#d92d20}.tp-judges .no em{background:#fee4e2;color:#b42318}
.tp-table td:has(.tp-judges){min-width:230px}
</style>
<div class="competition-project-head">
    <div>
        <h1>{{ $competition->name }}</h1>
        <p>Tất cả dự án vào Chung kết và lựa chọn của từng giám khảo được phân công. Việc chọn vào Talent Pool do <b>giám khảo thực hiện ở cổng chấm thi</b>, trang này chỉ để xem.</p>
    </div>
    <a href="{{ route('admin.competitions.reports.index', $competition) }}"><i class="fa-solid fa-file-export"></i> Báo cáo & xuất file</a>
</div>
@include('admin.competitions.talent._tabs')

<section class="rs-card" data-talent-projects="{{ $competition->id }}">
@if($finalists->isEmpty())
    <p class="rs-empty">Chưa có dự án nào vào Chung kết. Hãy duyệt dự án ở mục "Xét chọn & giải thưởng".</p>
@else
    <div class="tp-filters" data-filters>
        <label class="rs-field tp-search">Tìm kiếm<input type="search" data-f="q" placeholder="Mã, tên dự án, đơn vị, thành viên, giám khảo" autocomplete="off"></label>
        @foreach($filterOptions as $key => [$label, $options])
            <div class="rs-field">{{ $label }}
                <details class="tp-multi" data-multi="{{ $key }}">
                    <summary aria-label="{{ $label }}"><span>Tất cả</span><i class="fa-solid fa-chevron-down"></i></summary>
                    <div>
                        <label><input type="checkbox" data-multi-all autocomplete="off"> Tất cả</label>
                        @foreach($options as $option)<label><input type="checkbox" value="{{ $option }}" autocomplete="off"> {{ $option }}</label>@endforeach
                    </div>
                </details>
            </div>
        @endforeach
        <label class="rs-field" @if(count($stages) === 1) style="display:none" @endif>Xét theo điểm<select data-f="stage" autocomplete="off">@foreach($stages as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
        <label class="rs-field tp-short">Điểm từ<input type="number" min="0" step="any" data-f="min" placeholder="VD: 80" autocomplete="off"></label>
        <label class="rs-field tp-short">Top mỗi khối<input type="number" min="1" step="1" data-f="top" placeholder="VD: 10" autocomplete="off"></label>
        <label class="rs-field">Sắp xếp<select data-f="sort" autocomplete="off"><option value="score">Điểm cao → thấp</option><option value="score_asc">Điểm thấp → cao</option><option value="code">Mã dự án</option><option value="title">Tên dự án</option></select></label>
        <button class="rs-btn light" type="button" data-reset><i class="fa-solid fa-rotate-left"></i> Đặt lại</button>
    </div>
    <div class="tp-chips" data-chips>
        <button type="button" data-state="">Tất cả ({{ $finalists->count() }})</button>
        <button type="button" data-state="1">Có giám khảo chọn ({{ $finalists->where('picked', '>', 0)->count() }})</button>
        <button type="button" data-state="0">Chưa giám khảo nào chọn ({{ $finalists->where('picked', 0)->count() }})</button>
    </div>
        <div class="tp-bar"><span data-count role="status"></span></div>
        <div class="rs-table-wrap"><table class="rs-table tp-table">
            <thead><tr>
                <th>Dự án</th><th>Đối tượng / Lĩnh vực</th><th>Đơn vị</th>@foreach($stages as $label)<th class="num">{{ $label }}</th>@endforeach<th>Giám khảo chọn vào Talent Pool</th><th></th>
            </tr></thead>
            <tbody>
            @foreach($finalists as $project)
                <tr @class(['is-selected' => $project->picked]) data-row data-code="{{ $project->code }}" data-title="{{ $project->title }}" data-search="{{ $project->code }} {{ $project->title }} {{ $project->institution }} {{ $project->sender }} {{ $project->members->implode(' ') }} {{ $project->judges->pluck('name')->implode(' ') }}"
                    data-audience="{{ $project->audience }}" data-category="{{ $project->category }}" data-sender="{{ $project->sender }}" data-selected="{{ $project->picked ? 1 : 0 }}"
                    data-final="{{ $project->final_score }}" data-final-rank="{{ $project->final_rank }}" data-semi="{{ $project->semi_score }}" data-semi-rank="{{ $project->semi_rank }}">
                    <td><b>{{ $project->title }}</b><small>{{ $project->code }}</small>@if($project->members->isNotEmpty())<small>{{ $project->members->implode(', ') }}</small>@endif</td>
                    <td>{{ $project->audience ?: '—' }}<small>{{ $project->category ?: '—' }}</small></td>
                    <td>{{ $project->institution ?: '—' }}@if($project->sender && $project->sender !== $project->institution)<small>{{ $project->sender }}</small>@endif</td>
                    @foreach(array_keys($stages) as $stage)
                        <td class="num">{{ $fmt($project->{$stage.'_score'}) }}@if($project->{$stage.'_rank'})<small>Hạng {{ $project->{$stage.'_rank'} }} trong khối</small>@endif</td>
                    @endforeach
                    <td>@if($project->judges->isEmpty())<span class="tp-off">Chưa phân công giám khảo</span>@else
                        <b>{{ $project->picked }}/{{ $project->judges->count() }} giám khảo chọn</b>
                        <ul class="tp-judges">@foreach($project->judges as $judge)
                            @php([$state, $icon, $text] = match ($judge->choice) { true => ['yes', 'fa-solid fa-square-check', 'Đã chọn'], false => ['no', 'fa-solid fa-square-xmark', 'Không chọn'], default => ['wait', 'fa-regular fa-square', 'Chưa chọn'] })
                            <li class="{{ $state }}"><i class="{{ $icon }}" aria-hidden="true"></i><span>{{ $judge->name }}</span><em>{{ $text }}</em></li>
                        @endforeach</ul>@endif</td>
                    <td>@if($canViewProject)<a class="rs-btn light" href="{{ route('admin.competitions.projects.show', [$competition, $project->id]) }}" target="_blank" rel="noopener"><i class="fa-regular fa-eye"></i> Xem dự án</a>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <p class="rs-empty" data-empty hidden>Không có dự án nào phù hợp bộ lọc.</p>
@endif
</section>
@if($finalists->isNotEmpty())
<script>
(() => {
    const root = document.querySelector('[data-talent-projects]');
    const $ = selector => root.querySelector(selector);
    const $$ = selector => [...root.querySelectorAll(selector)];
    const storeKey = 'talent-projects-view-' + root.dataset.talentProjects;
    const normalize = text => text.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').replace(/đ/g, 'd').replace(/\s+/g, ' ').trim();
    const rows = $$('[data-row]').map(row => ({ row, key: normalize(row.dataset.search) }));
    const fields = Object.fromEntries($$('[data-f]').map(field => [field.dataset.f, field]));
    const multis = $$('[data-multi]').map(menu => ({ menu, name: menu.dataset.multi, all: menu.querySelector('[data-multi-all]'), boxes: [...menu.querySelectorAll('input[value]')], text: menu.querySelector('summary span') }));
    const chips = $$('[data-state]');
    const number = value => value === '' || value === undefined ? null : Number(value);
    let state = '';

    const apply = () => {
        const words = normalize(fields.q.value).split(' ').filter(Boolean);
        const stage = fields.stage.value;
        const min = number(fields.min.value), top = number(fields.top.value);
        const chosen = multis.map(multi => {
            const values = multi.boxes.filter(box => box.checked).map(box => box.value);
            const every = values.length === multi.boxes.length;
            multi.all.checked = every && values.length > 0;
            multi.all.indeterminate = values.length > 0 && !every;
            multi.text.textContent = !values.length || every ? 'Tất cả' : values.length === 1 ? values[0] : `Đã chọn ${values.length}`;
            multi.menu.classList.toggle('is-active', values.length > 0 && !every);
            return [multi.name, every ? [] : values];
        });
        rows.forEach(({ row, key }) => {
            const data = row.dataset, score = number(data[stage]), rank = number(data[stage + 'Rank']);
            row.hidden = !(words.every(word => key.includes(word))
                && chosen.every(([name, values]) => !values.length || values.includes(data[name]))
                && (state === '' || data.selected === state)
                && (min === null || (score !== null && score >= min))
                && (top === null || (rank !== null && rank <= top)));
        });
        const direction = fields.sort.value === 'score_asc' ? 1 : -1;
        const text = name => (a, b) => a.row.dataset[name].localeCompare(b.row.dataset[name], 'vi', { numeric: true });
        const byScore = (a, b) => {
            const x = number(a.row.dataset[stage]), y = number(b.row.dataset[stage]);
            if (x === null || y === null) return (x === null) - (y === null) || text('code')(a, b);
            return direction * (x - y) || text('code')(a, b);
        };
        const body = $('tbody');
        [...rows].sort(['code', 'title'].includes(fields.sort.value) ? text(fields.sort.value) : byScore).forEach(({ row }) => body.append(row));
        chips.forEach(chip => chip.classList.toggle('active', chip.dataset.state === state));
        $('[data-empty]').hidden = rows.some(({ row }) => !row.hidden);
        $('[data-count]').textContent = `Hiện ${rows.filter(({ row }) => !row.hidden).length}/${rows.length} dự án`;
        try {
            sessionStorage.setItem(storeKey, JSON.stringify({ state, fields: Object.fromEntries(Object.entries(fields).map(([name, field]) => [name, field.value])), multis: Object.fromEntries(chosen) }));
        } catch {}
    };

    // Giữ bộ lọc sau khi lưu hoặc tải lại trang.
    try {
        const saved = JSON.parse(sessionStorage.getItem(storeKey));
        if (saved) {
            state = saved.state ?? '';
            Object.entries(saved.fields ?? {}).forEach(([name, value]) => { if (fields[name]) fields[name].value = value; });
            multis.forEach(multi => multi.boxes.forEach(box => { box.checked = (saved.multis?.[multi.name] ?? []).includes(box.value); }));
        }
    } catch {}

    Object.values(fields).forEach(field => {
        field.addEventListener('input', apply);
        field.addEventListener('change', apply);
    });
    multis.forEach(multi => {
        multi.menu.addEventListener('change', event => {
            if (event.target === multi.all) multi.boxes.forEach(box => { box.checked = multi.all.checked; });
            apply();
        });
        document.addEventListener('click', event => { if (!multi.menu.contains(event.target)) multi.menu.open = false; });
    });
    chips.forEach(chip => chip.addEventListener('click', () => { state = chip.dataset.state; apply(); }));
    $('[data-reset]').addEventListener('click', () => {
        state = '';
        Object.values(fields).forEach(field => { field.value = field.tagName === 'SELECT' ? field.options[0].value : ''; });
        multis.forEach(multi => multi.boxes.forEach(box => { box.checked = false; }));
        apply();
    });
    apply();
})();
</script>
@endif
@endsection
