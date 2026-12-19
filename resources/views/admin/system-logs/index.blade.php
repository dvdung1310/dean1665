@extends('layouts.admin')
@section('title', 'Nhật ký hệ thống')
@section('content')
<style>
.syslog-filters{display:grid;grid-template-columns:minmax(200px,1.4fr) repeat(4,minmax(140px,1fr));gap:10px;margin-top:16px}
.syslog-filters input,.syslog-filters select{width:100%;height:40px;padding:0 12px;border:1px solid #d0d9e6;border-radius:8px!important;background:#fff;font-size:14px}
.syslog-filters .syslog-dates{display:flex;gap:6px;align-items:center;grid-column:span 2}.syslog-dates span{color:#667085;font-size:13px;white-space:nowrap}
.syslog-filters .syslog-buttons{display:flex;gap:8px;grid-column:span 3;justify-content:flex-end}
.syslog-filters button,.syslog-filters a{display:inline-flex;align-items:center;gap:6px;height:40px;padding:0 16px;border-radius:8px!important;font-weight:700;font-size:14px;border:1px solid #0b3d91;background:#0b3d91;color:#fff;text-decoration:none}
.syslog-filters a{background:#fff;color:#0b3d91}
.syslog-table{width:100%;border-collapse:collapse;font-size:13.5px}
.syslog-table th,.syslog-table td{padding:11px 12px;border-bottom:1px solid #edf0f4;text-align:left;vertical-align:top}
.syslog-table th{background:#f4f7fc;color:#344054;font-size:12.5px;white-space:nowrap}
.syslog-table small{display:block;color:#667085;font-size:12px;margin-top:2px}
.syslog-badge{display:inline-block;padding:3px 9px;border-radius:10px!important;color:#fff;font-size:11.5px;font-weight:700;white-space:nowrap}
.syslog-actor{display:inline-block;margin-top:3px;padding:1px 7px;border-radius:8px!important;background:#f2f4f7;color:#475467;font-size:11px}
.syslog-actor.submitter{background:#fef0c7;color:#93370d}
.syslog-changes{margin-top:6px}.syslog-changes summary{cursor:pointer;color:#0b3d91;font-size:12.5px;font-weight:700}
.syslog-diff{width:100%;margin-top:6px;border-collapse:collapse;font-size:12.5px;table-layout:fixed}
.syslog-diff td{padding:6px 8px;border:1px solid #edf0f4;white-space:pre-line;overflow-wrap:anywhere;vertical-align:top}
.syslog-diff td:first-child{width:150px;font-weight:700;color:#344054;background:#f9fafb}
.syslog-diff thead td{font-weight:700;font-size:11.5px;text-transform:uppercase}.syslog-diff .old{background:#fef3f2;color:#912018}.syslog-diff .new{background:#ecfdf3;color:#05603a}
.syslog-note{margin-top:6px;padding:6px 9px;border-left:3px solid #0b3d91;background:#f4f7fc;color:#344054;font-size:12.5px;white-space:pre-line}
.syslog-wrap{overflow-x:auto}
@media(max-width:1100px){.syslog-filters{grid-template-columns:1fr 1fr}.syslog-filters .syslog-dates,.syslog-filters .syslog-buttons{grid-column:1/-1}}
</style>

<section class="user-filter-card">
    <div class="user-filter-head">
        <div>
            <h1>Nhật ký hệ thống</h1>
            <p>Các thao tác sửa, xóa và thay đổi trạng thái của dự án: ai thực hiện, lúc nào, thay đổi những gì.</p>
        </div>
    </div>
    <form class="syslog-filters" method="GET" action="{{ route('admin.system-logs.index') }}">
        <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Mã, tên dự án hoặc nội dung" aria-label="Tìm dự án">
        <input name="actor" value="{{ $filters['actor'] ?? '' }}" placeholder="Người thực hiện" aria-label="Người thực hiện">
        <select name="competition_id" aria-label="Cuộc thi"><option value="">Tất cả cuộc thi</option>@foreach($competitions as $id => $name)<option value="{{ $id }}" @selected((string) ($filters['competition_id'] ?? '') === (string) $id)>{{ Str::limit($name, 40) }}</option>@endforeach</select>
        <select name="action" aria-label="Thao tác"><option value="">Tất cả thao tác</option>@foreach(\App\Models\SystemLog::ACTIONS as $key => [$label])<option value="{{ $key }}" @selected(($filters['action'] ?? '') === $key)>{{ $label }}</option>@endforeach</select>
        <select name="actor_type" aria-label="Loại tài khoản"><option value="">Mọi loại tài khoản</option>@foreach(\App\Models\SystemLog::ACTORS as $key => $label)<option value="{{ $key }}" @selected(($filters['actor_type'] ?? '') === $key)>{{ $label }}</option>@endforeach</select>
        <div class="syslog-dates"><span>Từ ngày</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="Từ ngày"><span>đến</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" aria-label="Đến ngày"></div>
        <div class="syslog-buttons">
            <button type="submit"><i class="fa-solid fa-sliders"></i> Lọc</button>
            @if($filtered)<a href="{{ route('admin.system-logs.index') }}"><i class="fa-solid fa-rotate-left"></i> Đặt lại</a>@endif
        </div>
    </form>
</section>

<section class="user-table-card">
    <div class="user-result-bar">
        <span>Hiển thị <b>{{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }}</b> trong <b>{{ $logs->total() }}</b> thao tác</span>
    </div>
    <div class="syslog-wrap"><table class="syslog-table">
        <thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Thao tác</th><th>Dự án</th><th style="width:45%">Nội dung thay đổi</th></tr></thead>
        <tbody>
        @forelse($logs as $log)
            <tr>
                <td style="white-space:nowrap">{{ $log->created_at?->format('d/m/Y') }}<small>{{ $log->created_at?->format('H:i:s') }}</small></td>
                <td><b>{{ $log->actor_name }}</b><br><span @class(['syslog-actor', 'submitter' => $log->actor_type === 'submitter'])>{{ \App\Models\SystemLog::ACTORS[$log->actor_type] ?? $log->actor_type }}</span>@if($log->ip)<small>IP: {{ $log->ip }}</small>@endif</td>
                <td><span class="syslog-badge" style="background:{{ $log->actionColor() }}">{{ $log->actionLabel() }}</span></td>
                <td>
                    @if($log->competition && $log->action !== 'deleted' && Route::has('admin.competitions.projects.show'))
                        <a href="{{ route('admin.competitions.projects.show', [$log->competition_id, $log->project_id]) }}"><b>{{ $log->project_code ?: '#'.$log->project_id }}</b></a>
                    @else
                        <b>{{ $log->project_code ?: '#'.$log->project_id }}</b>
                    @endif
                    <small>{{ $log->project_title }}</small>
                    <small>{{ $log->competition?->name }}</small>
                </td>
                <td>
                    <b>{{ $log->summary }}</b>
                    @if($log->note)<div class="syslog-note">{{ $log->note }}</div>@endif
                    @if($log->changes)
                        <details class="syslog-changes" @if(count($log->changes) <= 3 && $log->action !== 'deleted') open @endif>
                            <summary>{{ $log->action === 'deleted' ? 'Thông tin dự án trước khi xóa' : count($log->changes).' trường thay đổi' }}</summary>
                            <table class="syslog-diff">
                                @if($log->action !== 'deleted')<thead><tr><td>Trường</td><td class="old">Trước</td><td class="new">Sau</td></tr></thead>@endif
                                <tbody>
                                @foreach($log->changes as $label => [$old, $new])
                                    <tr>
                                        <td>{{ $label }}</td>
                                        @if($log->action === 'deleted')
                                            <td colspan="2">{{ $old }}</td>
                                        @else
                                            <td class="old">{{ filled($old) ? $old : '(trống)' }}</td>
                                            <td class="new">{{ filled($new) ? $new : '(trống)' }}</td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody></table>
                        </details>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" style="text-align:center;color:#667085;padding:30px">Chưa có thao tác nào phù hợp.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="user-pagination">{{ $logs->links() }}</div>
</section>
@endsection
