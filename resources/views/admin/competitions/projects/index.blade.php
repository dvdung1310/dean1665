@extends('layouts.admin')
@section('title','Quản lý dự án')
@section('content')
<div class="competition-project-head">
    <div>
        <h1>{{ $competition->name }}</h1>
        <p>Có <b class="competition-project-count">{{ number_format($projects->total()) }}</b> dự án trong cuộc thi.</p>
    </div>
    @if(auth()->user()->canOpenCompetitionSection($competition, 'configuration'))
        <a href="{{ route('admin.competitions.show', $competition) }}"><i class="fa-solid fa-arrow-left"></i> Cấu hình cuộc thi</a>
    @else
        <a href="{{ route('admin.competitions.index') }}"><i class="fa-solid fa-arrow-left"></i> Danh sách cuộc thi</a>
    @endif
</div>

<section class="competition-project-list">
    <form class="competition-project-filters" method="get" action="{{ route('admin.competitions.projects.index',$competition) }}">
        <label class="competition-project-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q']??'' }}" placeholder="Tên hoặc mã dự án..."></label>
        <label><span>Lĩnh vực</span><select name="category_id"><option value="">Tất cả lĩnh vực</option>@foreach($categories as $id=>$name)<option value="{{ $id }}" @selected((string)($filters['category_id']??'')===(string)$id)>{{ $name }}</option>@endforeach</select></label>
        <div>
            <label><span>Đối tượng</span><select name="audience_id" data-project-filter-audience><option value="">Tất cả đối tượng</option>@foreach($audiences as $audience)<option value="{{ $audience->id }}" data-institution-group="{{ $audience->institutionGroup() }}" @selected((string) ($filters['audience_id'] ?? '') === (string) $audience->id)>{{ $audience->name }}</option>@endforeach</select></label>
            <label><span>Sở GD&ĐT / tỉnh thành</span><select name="province_id" data-project-filter-province><option value="">Tất cả tỉnh thành</option>@foreach($provinces as $province)<option value="{{ $province->id }}" @selected((string)($filters['province_id']??'')===(string)$province->id)>{{ $province->name }}</option>@endforeach</select></label>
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
        <button class="competition-filter-submit" type="submit"><i class="fa-solid fa-filter"></i> Lọc</button>
        @if(collect($filters)->filter(fn($value)=>filled($value)&&$value!==20)->isNotEmpty())<a class="competition-filter-reset" href="{{ route('admin.competitions.projects.index',$competition) }}" title="Xóa bộ lọc"><i class="fa-solid fa-rotate-left"></i></a>@endif
        <a class="competition-export-excel" href="{{ route('admin.competitions.projects.export', array_merge(['competition'=>$competition], request()->except(['page','per_page']))) }}"><i class="fa-solid fa-file-excel"></i> Xuất Excel</a>
    </form>
    <div class="competition-project-table-wrap">
        <table class="competition-project-table compact">
            <thead><tr><th>ID</th><th>Tiêu đề</th><th>Lĩnh vực</th><th>Đối tượng</th><th>Các vòng thi</th><th>Trạng thái</th><th>TK quản lý</th><th>Thời gian nộp</th><th>Điểm</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($projects as $project)
                @php($officer=$project->data['officer']??[])
                <tr>
                    <td>{{ $project->id }}</td>
                    <td><div class="competition-project-title"><a href="{{ route('admin.competitions.projects.show',[$competition,$project->id]) }}">{{ $project->title }}</a></div></td>
                    <td>{{ $categories[$project->category_id]??'—' }}</td>
                    <td>{{ $audiences->find($project->audience_id)?->name ?? '—' }}</td>
                    <td><form method="post" action="{{ route('admin.competitions.projects.round',[$competition,$project->id]) }}">@csrf @method('patch')<select class="project-round-select" name="current_round_id" data-project="{{ $project->id }}" onchange="this.form.submit()">@foreach($rounds as $round)<option value="{{ $round->id }}" data-score="{{ $roundScores[$project->id][$round->id]??'' }}" @selected((int)$project->current_round_id===(int)$round->id)>{{ $round->name }}</option>@endforeach</select></form></td>
                    <td><form method="post" action="{{ route('admin.competitions.projects.status',[$competition,$project->id]) }}">@csrf @method('patch')<select class="project-status-select" name="status" onchange="this.form.submit()">@if($project->status==='hidden')<option value="hidden" selected disabled>Ẩn (cũ)</option>@endif<option value="draft" @selected($project->status==='draft')>Nháp</option><option value="submitted" @selected($project->status==='submitted')>Nộp chính thức</option><option value="reviewed" @selected($project->status==='reviewed')>Thẩm định</option></select></form></td>
                    <td><a class="project-manager-link" href="mailto:{{ $officer['email']??'' }}">{{ $project->submitted_by??'—' }}</a><small class="project-manager-name">{{ $officer['name']??'' }}</small></td>
                    <td>{{ $project->submitted_at ? \Carbon\Carbon::parse($project->submitted_at)->format('d/m/Y H:i') : '—' }}</td>
                    <td @class(['score-difference-warning' => $scoreWarnings->has($project->id)])><b class="project-score" data-project-score="{{ $project->id }}">{{ $project->average_score!==null?number_format((float)$project->average_score,1):'0' }}</b></td>
                    <td><div class="project-row-actions"><a href="{{ route('admin.competitions.projects.show',[$competition,$project->id]) }}"><i class="fa-regular fa-eye"></i> Xem</a><a href="{{ route('admin.competitions.projects.edit',[$competition,$project->id]) }}"><i class="fa-regular fa-pen-to-square"></i> Sửa</a><form method="post" action="{{ route('admin.competitions.projects.destroy',[$competition,$project->id]) }}" onsubmit="return confirm('Xóa vĩnh viễn dự án và các tệp lưu riêng của dự án?')">@csrf @method('delete')<button><i class="fa-regular fa-trash-can"></i> Xóa</button></form></div></td>
                </tr>
            @empty
                <tr><td colspan="10"><div class="competition-project-empty"><i class="fa-regular fa-folder-open"></i><b>Chưa có dự án nào</b><span>Các bài dự thi sau khi nộp sẽ xuất hiện tại đây.</span></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($projects->hasPages())<div class="competition-project-pagination">{{ $projects->links() }}</div>@endif
</section>
<script>document.addEventListener('DOMContentLoaded',()=>{document.querySelectorAll('.project-round-select').forEach(select=>select.addEventListener('change',()=>{const score=select.options[select.selectedIndex].dataset.score;document.querySelector(`[data-project-score="${select.dataset.project}"]`).textContent=score!==''?Number(score).toFixed(1):'0'}));});</script>
<script>
(() => {
    const audience = document.querySelector('[data-project-filter-audience]');
    const province=document.querySelector('[data-project-filter-province]');
    const field = document.querySelector('[data-project-filter-institution]');
    const search = field.querySelector('[data-institution-search]');
    const select = field.querySelector('select');
    const picker = field.querySelector('[data-institution-picker]');
    const label = field.querySelector('[data-institution-label]');
    const [all, ...options] = Array.from(select.options);
    const normalize = text => text.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').replace(/đ/g, 'd').trim();

    const filter = () => {
        const selected = select.value;
        const keyword = normalize(search.value);
        const group=audience.selectedOptions[0]?.dataset.institutionGroup;
        select.replaceChildren(all, ...options.filter(option =>
            option.dataset.group===group && option.dataset.parent===province.value && (option.value===selected || normalize(option.textContent).includes(keyword))
        ));
        if(![...select.options].some(option=>option.value===selected))select.value='';
        select.value = selected;
    };
    const sync = () => {
        const enabled = ['university','vocational'].includes(audience.selectedOptions[0]?.dataset.institutionGroup) && Boolean(province.value);
        field.hidden = !enabled;
        select.disabled = !enabled;
        if (!enabled) {
            picker.open = false;
            search.value = '';
            select.value = '';
        }
        filter();
        label.textContent = select.selectedOptions[0]?.textContent.trim() || all.textContent;
    };

    audience.addEventListener('change', sync);
    province.addEventListener('change',()=>{select.value='';search.value='';sync();});
    search.addEventListener('input', filter);
    picker.addEventListener('toggle', () => {
        if (picker.open) search.focus();
    });
    select.addEventListener('change', () => {
        label.textContent = select.selectedOptions[0]?.textContent.trim() || all.textContent;
        picker.open = false;
        search.value = '';
        filter();
        picker.querySelector('summary').focus();
    });
    document.addEventListener('click', event => {
        if (!picker.contains(event.target)) picker.open = false;
    });
    sync();
})();
</script>
@endsection
