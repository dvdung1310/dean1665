@extends('layouts.admin')
@section('title','Tổ chấm thi')
@section('content')
@include('admin.competitions.panels.styles')
<div class="competition-project-head">
    <div>
        <h1>{{ $competition->name }}</h1>
        <p>Có <b class="competition-project-count">{{ $panels->count() }}</b> tổ chấm thi. Tổ trưởng, tổ phó xem được điểm do tổ mình chấm theo đối tượng, lĩnh vực được phân công; một cán bộ có thể ở nhiều tổ.</p>
    </div>
    <div class="panel-head-actions">
        <a href="{{ route('admin.competitions.judges.index', $competition) }}"><i class="fa-solid fa-user-check"></i> Phân công chấm thi</a>
        <a class="panel-add-btn" href="{{ route('admin.competitions.panels.create', $competition) }}"><i class="fa-solid fa-plus"></i> Thêm tổ</a>
    </div>
</div>

<section class="competition-project-list">
    <div class="competition-project-table-wrap">
        <table class="competition-project-table compact panel-table">
            <thead><tr><th>STT</th><th>Tên tổ</th><th class="col-aud">Đối tượng dự thi</th><th class="col-cats">Lĩnh vực phụ trách</th><th class="col-person">Tổ trưởng</th><th class="col-person">Tổ phó</th><th>Thành viên</th><th>Action</th></tr></thead>
            <tbody>
            @forelse($panels as $panel)
                @php
                    $byRole = $panel->members->groupBy('role');
                    $nameOf = fn ($member) => $judges->firstWhere('id', $member->judge_id)?->name;
                @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td><div class="competition-project-title"><a href="{{ route('admin.competitions.panels.edit', [$competition, $panel]) }}">{{ $panel->name }}</a></div>@if($panel->note)<small class="project-manager-name">{{ $panel->note }}</small>@endif</td>
                    <td><div class="panel-cats">@forelse($panel->audienceIds() as $id)<span class="panel-cat">{{ $audiences[$id] ?? 'Đã xóa' }}</span>@empty<span class="panel-cat all">Tất cả đối tượng</span>@endforelse</div></td>
                    <td><div class="panel-cats">@forelse($panel->categoryIds() as $id)<span class="panel-cat">{{ $categories[$id] ?? 'Đã xóa' }}</span>@empty<span class="panel-cat all">Tất cả lĩnh vực</span>@endforelse</div></td>
                    @foreach(['leader', 'deputy'] as $role)
                        <td>
                            @forelse($byRole[$role] ?? [] as $member)
                                @if($nameOf($member))<span class="panel-role {{ $role }}">{{ $nameOf($member) }}</span>@endif
                            @empty
                                <span class="panel-muted">—</span>
                            @endforelse
                        </td>
                    @endforeach
                    <td>@php
                        $memberCount = collect($byRole['member'] ?? [])->filter(fn ($member) => $nameOf($member))->count();
                    @endphp<span class="panel-count">{{ $memberCount }} người</span></td>
                    <td><div class="project-row-actions"><a href="{{ route('admin.competitions.panels.edit', [$competition, $panel]) }}"><i class="fa-regular fa-pen-to-square"></i> Sửa</a><form method="post" action="{{ route('admin.competitions.panels.destroy', [$competition, $panel]) }}" onsubmit="return confirm('Xóa {{ $panel->name }}?')">@csrf @method('delete')<button><i class="fa-regular fa-trash-can"></i> Xóa</button></form></div></td>
                </tr>
            @empty
                <tr><td colspan="8"><div class="competition-project-empty"><i class="fa-solid fa-people-group"></i><b>Chưa có tổ chấm thi</b><span>Bấm “Thêm tổ” để tạo tổ, chọn lĩnh vực phụ trách và tổ trưởng, tổ phó, thành viên.</span></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
