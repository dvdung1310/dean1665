@extends('layouts.admin')
@section('title','Gắn cờ kiểm tra')
@section('content')
@include('admin.competitions.flags.styles')
<style>
.flag-summary{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 14px}
.flag-summary a{display:flex;flex-direction:column;gap:2px;min-width:140px;padding:10px 14px;border:1px solid #d0d9e6!important;border-radius:8px!important;background:#fff;color:#344054;font-size:12px}
.flag-summary a b{font-size:20px;color:#101828}
.flag-summary a.active{border-color:#0b3d91!important;box-shadow:0 0 0 2px #dbe7fb}
.flag-filters{display:flex;flex-wrap:wrap;align-items:flex-end;gap:10px;margin:0 0 14px}
.flag-filters label{display:flex;flex-direction:column;gap:4px;font-size:12px;font-weight:600;color:#475467}
.flag-filters input,.flag-filters select{padding:7px 10px;border:1px solid #cfd9e6!important;border-radius:6px!important;font-size:13px;background:#fff;min-width:200px}
.flag-filters button,.flag-new summary{padding:8px 14px;border:0;border-radius:6px!important;background:#0b3d91;color:#fff;font-size:13px;font-weight:700;cursor:pointer}
.flag-filters a{padding:8px 4px;color:#475467;font-size:13px}
.flag-new{margin:0 0 16px}
.flag-new summary{display:inline-flex;align-items:center;gap:6px;list-style:none;background:#b42318}
.flag-new summary::-webkit-details-marker{display:none}
.flag-new form{display:grid;grid-template-columns:200px 1fr;gap:10px;margin-top:10px;padding:14px;border:1px solid #d0d9e6!important;border-radius:8px!important;background:#fff}
.flag-new label{display:flex;flex-direction:column;gap:4px;font-size:12px;font-weight:600;color:#475467}
.flag-new input,.flag-new select,.flag-new textarea{padding:7px 10px;border:1px solid #cfd9e6!important;border-radius:6px!important;font-size:13px;font-family:inherit}
.flag-new .wide{grid-column:1/-1}
.flag-new button{justify-self:start;padding:8px 14px;border:0;border-radius:6px!important;background:#b42318;color:#fff;font-weight:700;cursor:pointer}
.flag-project{display:grid;gap:10px;margin:0 0 16px;padding:14px;border:1px solid #d0d9e6!important;border-radius:10px!important;background:#fff}
.flag-project-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px}
.flag-project-head h2{margin:0;font-size:15px}
.flag-project-head h2 a{color:#0b3d91}
.flag-project-head span{color:#667085;font-size:12px}
.flag-empty{padding:30px;text-align:center;color:#667085;border:1px dashed #d0d5dd!important;border-radius:10px!important;background:#fff}
.flag-policy-table{width:100%;margin:0 0 16px;border-collapse:collapse;font-size:12px;background:#fff}
.flag-policy-table th,.flag-policy-table td{padding:7px 10px;border:1px solid #e4e7ec;text-align:left;vertical-align:top}
.flag-policy-table th{background:#f8fafc;color:#344054}
@media(max-width:700px){.flag-new form{grid-template-columns:1fr}}
</style>
@php($statusLabels = ['draft'=>'Nháp','submitted'=>'Nộp chính thức','reviewed'=>'Thẩm định','hidden'=>'Ẩn'])
<div class="competition-project-head">
    <div>
        <h1>{{ $competition->name }}</h1>
        <p>Chỉ liệt kê các dự án bị gắn cờ. Hệ thống chỉ gắn cờ để Ban Tổ chức xác minh, không tự kết luận hay loại dự án. Cờ đã xử lý vẫn được lưu lại cùng lịch sử; cờ tự động sẽ tự gỡ khi dữ liệu đã được sửa.</p>
    </div>
    <a href="{{ route('admin.competitions.projects.index', $competition) }}"><i class="fa-solid fa-arrow-left"></i> Quản lý dự án</a>
</div>

<nav class="flag-summary" aria-label="Lọc nhanh">
    <a href="{{ route('admin.competitions.flags.index', $competition) }}" @class(['active' => empty($filters['status'])])><b>{{ $counts['projects'] }}</b>Dự án từng bị gắn cờ</a>
    <a href="{{ route('admin.competitions.flags.index', [$competition, 'status' => 'pending']) }}" @class(['active' => ($filters['status'] ?? '') === 'pending'])><b style="color:#b42318">{{ $counts['pending'] }}</b>Dự án còn cờ chưa xử lý</a>
    <a href="{{ route('admin.competitions.flags.index', [$competition, 'status' => 'resolved']) }}" @class(['active' => ($filters['status'] ?? '') === 'resolved'])><b style="color:#027a48">{{ $counts['resolved_only'] }}</b>Dự án đã xử lý hết cờ</a>
    <a href="{{ route('admin.competitions.flags.index', [$competition, 'status' => 'removed']) }}" @class(['active' => ($filters['status'] ?? '') === 'removed'])><b style="color:#667085">{{ $counts['removed'] }}</b>Đã gỡ cờ (dữ liệu đã sửa)</a>
    @foreach(\App\Models\ProjectFlag::STATUSES as $value => $label)
        <a href="{{ route('admin.competitions.flags.index', [$competition, 'status' => $value]) }}" @class(['active' => ($filters['status'] ?? '') === $value])><b>{{ $counts[$value] }}</b>Cờ {{ mb_strtolower($label) }}</a>
    @endforeach
</nav>

<form class="flag-filters" method="get" action="{{ route('admin.competitions.flags.index', $competition) }}">
    <label>Tìm dự án<input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tên hoặc mã dự án…"></label>
    <label>Loại cờ<select name="type"><option value="">Tất cả loại cờ</option>@foreach(\App\Models\ProjectFlag::TYPES as $value => [$label])<option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }} ({{ $typeCounts[$value] ?? 0 }})</option>@endforeach</select></label>
    <label>Trạng thái<select name="status"><option value="">Tất cả (kể cả đã xử lý)</option><option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Chưa xử lý xong</option><option value="resolved" @selected(($filters['status'] ?? '') === 'resolved')>Đã kết luận</option><option value="removed" @selected(($filters['status'] ?? '') === 'removed')>Đã gỡ cờ (dữ liệu đã sửa)</option>@foreach(\App\Models\ProjectFlag::STATUSES as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
    <button type="submit"><i class="fa-solid fa-filter"></i> Lọc</button>
    @if(collect($filters)->filter()->isNotEmpty())<a href="{{ route('admin.competitions.flags.index', $competition) }}">Xóa bộ lọc</a>@endif
</form>

@if($canEdit)
<details class="flag-new" @if($errors->hasAny(['project','reason','type'])) open @endif>
    <summary><i class="fa-solid fa-flag"></i> Gắn cờ thủ công</summary>
    <form method="post" action="{{ route('admin.competitions.flags.store', $competition) }}">
        @csrf
        <label>Mã dự án *<input name="project" value="{{ old('project') }}" placeholder="VD: DA-261207-ABC123" required></label>
        <label>Loại cờ *<select name="type">@foreach(\App\Models\ProjectFlag::TYPES as $value => [$label])<option value="{{ $value }}" @selected(old('type', 'content_review') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label class="wide">Lý do gắn cờ *<textarea name="reason" rows="3" maxlength="2000" placeholder="VD: Có phản ánh nội dung sao chép từ dự án…" required>{{ old('reason') }}</textarea></label>
        <button type="submit">Gắn cờ</button>
    </form>
</details>
@endif

<details style="margin:0 0 16px">
    <summary style="cursor:pointer;color:#475467;font-size:13px;font-weight:600">Nguyên tắc gắn cờ và xử lý</summary>
    <table class="flag-policy-table" style="margin-top:8px">
        <thead><tr><th>Trường hợp</th><th>Cách xử lý</th></tr></thead>
        <tbody>@foreach(\App\Models\ProjectFlag::TYPES as [$label, $policy])<tr><td>{{ $label }}</td><td>{{ $policy }}</td></tr>@endforeach</tbody>
    </table>
</details>

@forelse($groups as $group)
    <section class="flag-project">
        <div class="flag-project-head">
            <h2><a href="{{ route('admin.competitions.projects.show', [$competition, $group->project->id]) }}">{{ $group->project->code }} — {{ $group->project->title }}</a></h2>
            <span>{{ $statusLabels[$group->project->status] ?? $group->project->status }} · Đầu mối: {{ $group->project->data['officer']['name'] ?? '—' }} · {{ $group->pending ? $group->pending.' cờ chưa xử lý xong' : 'Đã xử lý hết cờ (từng bị gắn cờ)' }}</span>
        </div>
        @foreach($group->flags as $flag)
            @include('admin.competitions.flags.card', ['flag' => $flag])
        @endforeach
    </section>
@empty
    <p class="flag-empty"><i class="fa-regular fa-circle-check"></i> Không có dự án nào bị gắn cờ{{ collect($filters)->filter()->isNotEmpty() ? ' theo bộ lọc này' : '' }}.</p>
@endforelse
{{ $groups->links() }}
@endsection
