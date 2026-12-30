@extends('layouts.admin')
@section('title','Quản lý dự án')
@section('content')
@php
    // Cột của bảng: khóa => [tên, độ rộng]. Tiêu đề luôn hiện, các cột khác bật/tắt ở nút "Cột hiển thị".
    $columns = \App\Services\Reports\FilteredProjectReport::COLUMNS;
    $optionalColumns = \App\Services\Reports\FilteredProjectReport::OPTIONAL;
@endphp
@include('admin.competitions.projects.filter-styles')
<style>
.competition-export-menu{position:relative}
.competition-export-menu>summary{list-style:none;cursor:pointer}
.competition-export-menu>summary::-webkit-details-marker{display:none}
.competition-export-menu>summary .fa-chevron-down{font-size:9px;transition:transform .15s}
.competition-export-menu[open]>summary .fa-chevron-down{transform:rotate(180deg)}
.competition-export-menu>div{position:absolute;right:0;top:calc(100% + 6px);z-index:30;box-sizing:border-box;width:min(340px,calc(100vw - 48px));padding:8px;border:1px solid #cfd9e6;border-radius:9px;background:#fff;box-shadow:0 12px 30px #1018282e}
.competition-export-menu>div>small{display:block;padding:4px 8px 6px;color:#667085;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.4px}
.competition-export-menu>div>a{display:flex;align-items:flex-start;gap:10px;padding:9px 8px;border-radius:7px;color:#172b4d;text-decoration:none}
.competition-export-menu>div>a:hover{background:#f0f5fc}
.competition-export-menu>div>a>i{width:28px;height:28px;flex:0 0 28px;display:grid;place-items:center;border-radius:6px;background:#eaf8f0;color:#15803d;font-size:12px}
.competition-export-menu>div>a.is-private>i{background:#fef3f2;color:#b42318}
.competition-export-menu>div>a span{display:flex;flex-direction:column;gap:2px}
.competition-export-menu>div>a b{font-size:12px}
.competition-export-menu>div>a em{color:#667085;font-size:10px;font-style:normal;line-height:1.4}
@foreach($columns as $key => [$label, $width])
#project-table [data-col="{{ $key }}"]{width:{{ $width }}%!important}
@endforeach
.project-column-menu>summary{display:inline-flex;align-items:center;gap:8px;box-sizing:border-box;height:38px;padding:0 14px;border:1px solid #c7d3e4!important;border-radius:9px!important;background:#fff;color:#344054;font-size:12px;font-weight:800;white-space:nowrap}
.competition-export-menu.project-column-menu>div{width:250px;max-height:min(520px,70vh);overflow-y:auto}
#project-table td.project-multiline{white-space:pre-line}
.competition-project-filters .project-column-menu>div>label{display:flex;flex-direction:row;align-items:center;gap:9px;padding:7px 8px;border-radius:6px;color:#172b4d;font-size:12px;font-weight:600;cursor:pointer}
.project-column-menu>div>label:hover{background:#f0f5fc}
.competition-project-filters .project-column-menu input{flex:none;width:16px;height:16px;min-height:0;margin:0;padding:0;accent-color:#0b3d91}
.project-column-menu>div>button{width:100%;margin-top:4px;padding:8px;border:0;border-top:1px solid #e5eaf0;background:transparent;color:#0b3d91;font-size:12px;font-weight:700;cursor:pointer}
@media(max-width:700px){.project-column-menu>summary{justify-content:center}.competition-export-menu{flex:1 1 100%}.competition-export-menu>summary{width:100%;box-sizing:border-box}}
</style>
<div class="competition-project-head">
    <div>
        <p>Có <b class="competition-project-count">{{ number_format($projects->total()) }}</b> dự án trong cuộc thi.</p>
    </div>
    @if(auth()->user()->canOpenCompetitionSection($competition, 'configuration'))
        <a href="{{ route('admin.competitions.show', $competition) }}"><i class="fa-solid fa-arrow-left"></i> Cấu hình cuộc thi</a>
    @else
        <a href="{{ route('admin.competitions.index') }}"><i class="fa-solid fa-arrow-left"></i> Danh sách cuộc thi</a>
    @endif
</div>

<section class="competition-project-list has-export-menu">
    <form class="competition-project-filters" data-filter-collapsible method="get" action="{{ route('admin.competitions.projects.index',$competition) }}">
        <label class="competition-project-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q']??'' }}" placeholder="Tên hoặc mã dự án..."></label>
        <label><span>Lĩnh vực</span><select name="category_id"><option value="">Tất cả lĩnh vực</option>@foreach($categories as $id=>$name)<option value="{{ $id }}" @selected((string)($filters['category_id']??'')===(string)$id)>{{ $name }}</option>@endforeach</select></label>
        <div class="project-filter-unit">
            <label><span>Đối tượng</span><select name="audience_id" data-project-filter-audience><option value="">Tất cả đối tượng</option>@foreach($audiences as $audience)<option value="{{ $audience->id }}" data-institution-group="{{ $audience->institutionGroup() }}" @selected((string) ($filters['audience_id'] ?? '') === (string) $audience->id)>{{ $audience->name }}</option>@endforeach</select></label>
            <label><span>Tỉnh/Thành phố</span><select name="province_id" data-project-filter-province><option value="">Tất cả tỉnh thành</option>@foreach($provinces as $province)<option value="{{ $province->id }}" @selected((string)($filters['province_id']??'')===(string)$province->id)>{{ $province->name }}</option>@endforeach</select></label>
            <div data-project-filter-institution @if(!in_array($audiences->find($filters['audience_id'] ?? null)?->institutionGroup(),['university','vocational']) || empty($filters['province_id'])) hidden @endif>
                <details data-institution-picker style="position:relative;margin-top:8px">
                    <summary style="cursor:pointer">Trường GDĐH/GDNN · <span data-institution-label></span></summary>
                    <div style="position:absolute;z-index:5;min-width:100%;padding:8px;background:#fff;border:1px solid #cfd9e6;border-radius:7px">
                <label><span>Tìm trường</span><input type="search" data-institution-search placeholder="Nhập tên trường…"></label>
                <label style="margin-top: 5px"><span>Chọn trường</span><select name="institution_id">
                    <option value="">Tất cả trường</option>
                    @foreach($institutions as $institution)
                        @if($institution->parent_id)<option value="{{ $institution->id }}" data-group="{{ $institution->quota_group }}" data-parent="{{ $institution->parent_id }}" @selected((string) ($filters['institution_id'] ?? '') === (string) $institution->id)>{{ $institution->name }}</option>@endif
                    @endforeach
                </select></label>
                    </div>
                </details>
            </div>
        </div>
        <label><span>Vòng thi</span><select name="current_round_id"><option value="">Tất cả vòng thi</option>@foreach($rounds as $round)<option value="{{ $round->id }}" @selected((string)($filters['current_round_id']??'')===(string)$round->id)>{{ $round->name }}</option>@endforeach</select></label>
        <label><span>Trạng thái</span><select name="status"><option value="">Tất cả trạng thái</option>@foreach($statuses as $status)<option value="{{ $status }}" @selected(($filters['status']??'')===$status)>{{ ['draft'=>'Nháp','submitted'=>'Nộp chính thức','reviewed'=>'Thẩm định'][$status] }}</option>@endforeach</select></label>
        <label class="competition-project-per-page"><span>Hiển thị</span><select name="per_page">@foreach([20,50,100,200,300,400,500] as $size)<option value="{{ $size }}" @selected($perPage===$size)>{{ $size }} dòng</option>@endforeach</select></label>
        <div class="project-filter-actions">
        <button type="button" class="filter-toggle" data-filter-toggle aria-expanded="false" title="Thêm bộ lọc"><i class="fa-solid fa-sliders"></i> Bộ lọc <sup>+</sup></button>
        <button class="competition-filter-submit" type="submit"><i class="fa-solid fa-filter"></i> Lọc</button>
        @if(collect($filters)->filter(fn($value)=>filled($value)&&$value!==20)->isNotEmpty())<a class="competition-filter-reset" href="{{ route('admin.competitions.projects.index',$competition) }}" title="Xóa bộ lọc"><i class="fa-solid fa-rotate-left"></i></a>@endif
        @php
            $exportQuery = array_merge(['competition' => $competition], request()->except(['page', 'per_page']));
        @endphp
        <details class="competition-export-menu project-column-menu" data-column-menu>
            <summary><i class="fa-solid fa-table-columns"></i> Cột hiển thị <i class="fa-solid fa-chevron-down"></i></summary>
            <div>
                <small>Chọn cột muốn hiện</small>
                @foreach($columns as $key => [$label])
                    @continue($key === 'title')
                    <label><input type="checkbox" value="{{ $key }}" autocomplete="off" @checked(!in_array($key, $optionalColumns, true))> {{ $label }}</label>
                @endforeach
                <button type="button" data-column-reset>Hiện tất cả</button>
            </div>
        </details>
        <details class="competition-export-menu">
            <summary class="competition-export-excel"><i class="fa-solid fa-file-excel"></i> Xuất Excel <i class="fa-solid fa-chevron-down"></i></summary>
            <div>
                <small>Theo bộ lọc hiện tại</small>
                <a href="{{ route('admin.competitions.projects.export-filtered', $exportQuery) }}" data-export-filtered><i class="fa-solid fa-filter"></i><span><b>Xuất theo bộ lọc</b><em>Đúng các dự án đang lọc và các cột đang tích ở "Cột hiển thị"</em></span></a>
                <a href="{{ route('admin.competitions.reports.registrations', $exportQuery) }}"><i class="fa-solid fa-list-check"></i><span><b>01. Danh sách hồ sơ đăng ký/tiếp nhận</b><em>Bản tổng hợp – không có thông tin cá nhân chi tiết</em></span></a>
                @if(auth()->user()->canExportPersonalData($competition))
                    <a href="{{ route('admin.competitions.reports.registrations', $exportQuery + ['ban' => 'noi-bo']) }}" class="is-private"><i class="fa-solid fa-user-shield"></i><span><b>01. Danh sách hồ sơ – bản nội bộ</b><em>Có ngày sinh, SĐT, email thành viên, người hướng dẫn, cán bộ nộp bài</em></span></a>
                @endif
                <a href="{{ route('admin.competitions.projects.export', $exportQuery) }}"><i class="fa-solid fa-table"></i><span><b>Danh sách dự án kèm điểm chấm</b><em>Mẫu xuất cũ: cán bộ nộp bài, thành viên, điểm giám khảo</em></span></a>
            </div>
        </details>
        </div>
        <div class="filter-extra filter-extra-row"><label><span>Sắp xếp theo điểm</span><select name="sort"><option value="">Mới nộp trước</option><option value="score_desc" @selected(($filters['sort']??'')==='score_desc')>Điểm cao → thấp</option><option value="score_asc" @selected(($filters['sort']??'')==='score_asc')>Điểm thấp → cao</option></select></label>
            @include('admin.competitions.projects.multi-unit-filter')
        </div>
    </form>
    <script>
    // Cột ẩn được nhớ trên trình duyệt này; chạy trước khi vẽ bảng để không bị nháy.
    (() => {
        const key = 'admin-project-hidden-columns-v2';
        const widths = @json(collect($columns)->map(fn ($column) => $column[1]));
        const boxes = [...document.querySelectorAll('[data-column-menu] input')];
        const style = document.head.appendChild(document.createElement('style'));
        const exportLink = document.querySelector('[data-export-filtered]');
        const apply = () => {
            const hidden = boxes.filter(box => !box.checked).map(box => box.value);
            const shown = Object.keys(widths).filter(col => !hidden.includes(col));
            const total = shown.reduce((sum, col) => sum + widths[col], 0);
            style.textContent = hidden.map(col => `#project-table [data-col="${col}"]{display:none!important}`).join('')
                + shown.map(col => `#project-table [data-col="${col}"]{width:${(widths[col] / total * 100).toFixed(3)}%!important}`).join('')
                // Bật nhiều cột hơn mặc định: bảng cuộn ngang thay vì ép chữ.
                + (total > 100 ? `.competition-project-table-wrap{overflow-x:auto!important}#project-table{min-width:${total * 12}px!important}` : '');
            const url = new URL(exportLink.href);
            url.searchParams.set('cols', shown.filter(col => col !== 'action').join(','));
            exportLink.href = url;
            return hidden;
        };
        const save = () => { const hidden = apply(); try { localStorage.setItem(key, JSON.stringify(hidden)); } catch {} };
        // Lần đầu có các cột bổ sung: giữ lựa chọn cũ, cột bổ sung mặc định tắt.
        const optional = @json($optionalColumns);
        let saved = optional;
        try { saved = JSON.parse(localStorage.getItem(key)) || [...(JSON.parse(localStorage.getItem('admin-project-hidden-columns')) || []), ...optional]; } catch {}
        boxes.forEach(box => { box.checked = !saved.includes(box.value); box.addEventListener('change', save); });
        document.querySelector('[data-column-reset]').addEventListener('click', () => { boxes.forEach(box => { box.checked = true; }); save(); });
        const menu = document.querySelector('[data-column-menu]');
        document.addEventListener('click', event => { if (!menu.contains(event.target)) menu.open = false; });
        apply();
    })();
    </script>
    <div class="competition-project-table-wrap">
        <table class="competition-project-table compact" id="project-table">
            <thead><tr>@foreach($columns as $key => [$label])<th data-col="{{ $key }}">{{ $label }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse($projects as $project)
                @php($officer=$project->data['officer']??[])
                @php($registration=$registrations[$project->id])
                <tr>
                    <td data-col="id">{{ $project->id }}</td>
                    <td data-col="code">{{ $registration['code'] ?: '—' }}</td>
                    <td data-col="title"><div class="competition-project-title"><a href="{{ route('admin.competitions.projects.show',[$competition,$project->id]) }}">{{ $project->title }}</a></div></td>
                    <td data-col="category">{{ $categories[$project->category_id]??'—' }}</td>
                    <td data-col="audience">{{ $audiences->find($project->audience_id)?->name ?? '—' }}</td>
                    <td data-col="province">{{ $projectProvinces[$project->id] ?? '—' }}</td>
                    <td data-col="institution">{{ $registration['institution'] ?: '—' }}</td>
                    <td data-col="sender">{{ $registration['sender'] ?: '—' }}</td>
                    <td data-col="leader">{{ $registration['leader'] ?: '—' }}</td>
                    <td data-col="members">{{ $registration['members'] ?: '—' }}</td>
                    <td data-col="mentors" class="project-multiline">{{ $registration['mentors'] ?: '—' }}</td>
                    <td data-col="round"><form method="post" action="{{ route('admin.competitions.projects.round',[$competition,$project->id]) }}">@csrf @method('patch')<select class="project-round-select" name="current_round_id" data-project="{{ $project->id }}" onchange="this.form.submit()">@foreach($rounds as $round)<option value="{{ $round->id }}" data-score="{{ $roundScores[$project->id][$round->id]??'' }}" @selected((int)$project->current_round_id===(int)$round->id)>{{ $round->name }}</option>@endforeach</select></form></td>
                    <td data-col="status"><form method="post" action="{{ route('admin.competitions.projects.status',[$competition,$project->id]) }}">@csrf @method('patch')<select class="project-status-select" name="status" onchange="this.form.submit()">@if($project->status==='hidden')<option value="hidden" selected disabled>Ẩn (cũ)</option>@endif<option value="draft" @selected($project->status==='draft')>Nháp</option><option value="submitted" @selected($project->status==='submitted')>Nộp chính thức</option><option value="reviewed" @selected($project->status==='reviewed')>Thẩm định</option></select></form></td>
                    <td data-col="state">{{ $registration['state'] ?: '—' }}</td>
                    <td data-col="version">{{ $registration['version'] ?: '—' }}</td>
                    <td data-col="manager"><a class="project-manager-link" href="mailto:{{ $officer['email']??'' }}">{{ $project->submitted_by??'—' }}</a><small class="project-manager-name">{{ $officer['name']??'' }}</small></td>
                    <td data-col="submitted">{{ $project->submitted_at ? \Carbon\Carbon::parse($project->submitted_at)->format('d/m/Y H:i') : '—' }}</td>
                    <td data-col="score" @class(['score-difference-warning' => $scoreWarnings->has($project->id)])><b class="project-score" data-project-score="{{ $project->id }}">{{ $project->average_score!==null?number_format((float)$project->average_score,1):'0' }}</b></td>
                    <td data-col="action"><div class="project-row-actions"><a href="{{ route('admin.competitions.projects.show',[$competition,$project->id]) }}"><i class="fa-regular fa-eye"></i> Xem</a><a href="{{ route('admin.competitions.projects.edit',[$competition,$project->id]) }}"><i class="fa-regular fa-pen-to-square"></i> Sửa</a><form method="post" action="{{ route('admin.competitions.projects.destroy',[$competition,$project->id]) }}" onsubmit="return confirm('Xóa vĩnh viễn dự án và các tệp lưu riêng của dự án?')">@csrf @method('delete')<button><i class="fa-regular fa-trash-can"></i> Xóa</button></form></div></td>
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) }}"><div class="competition-project-empty"><i class="fa-regular fa-folder-open"></i><b>Chưa có dự án nào</b><span>Các bài dự thi sau khi nộp sẽ xuất hiện tại đây.</span></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($projects->hasPages())<div class="competition-project-pagination">{{ $projects->links() }}</div>@endif
</section>
<script>document.addEventListener('DOMContentLoaded',()=>{document.querySelectorAll('.project-round-select').forEach(select=>select.addEventListener('change',()=>{const score=select.options[select.selectedIndex].dataset.score;document.querySelector(`[data-project-score="${select.dataset.project}"]`).textContent=score!==''?Number(score).toFixed(1):'0'}));});</script>
@include('admin.competitions.projects.filter-script')
@include('admin.competitions.projects.multi-unit-script')
@include('admin.partials.collapsible-filters')
@endsection
