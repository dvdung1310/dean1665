@extends('layouts.admin')
@section('title', 'Chi tiết tài khoản cán bộ nộp bài')
@section('content')
<style>
.submitter-show{display:grid;gap:15px;max-width:1100px}
.submitter-show dl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px 24px;margin:0}
.submitter-show dt{color:#667085;font-size:12px}
.submitter-show dd{margin:4px 0 0;color:#182230;font-size:14px;font-weight:700;overflow-wrap:anywhere}
.submitter-show .submitter-account-table{min-width:640px}
@media(max-width:560px){.submitter-show dl{grid-template-columns:1fr}}
</style>
<div class="submitter-edit-head"><div><h1>{{ $submitter->name }}</h1><p>Tạo ngày {{ $submitter->created_at->format('d/m/Y H:i') }}</p></div><a href="{{ route('admin.submitters.index') }}"><i class="fa-solid fa-arrow-left"></i> Danh sách tài khoản</a></div>
<div class="submitter-show">
    <section class="submitter-edit-main">
        <header><h2>Thông tin tài khoản</h2></header>
        <dl>
            <div><dt>Chức vụ</dt><dd>{{ $submitter->position ?: '—' }}</dd></div>
            <div><dt>Số điện thoại</dt><dd>{{ $submitter->phone }}</dd></div>
            <div><dt>Email đăng nhập</dt><dd>{{ $submitter->email }}</dd></div>
            <div><dt>Đối tượng dự thi</dt><dd>{{ implode(', ', $submitter->audiences ?? []) ?: '—' }}</dd></div>
            <div><dt>Đơn vị</dt><dd>{{ $submitter->unit ?: '—' }}</dd></div>
            <div><dt>Tỉnh/Thành phố</dt><dd>{{ $submitter->unit_province ?: '—' }}</dd></div>
            <div><dt>Công văn cử dự thi</dt><dd>@if($hasLetter){{ $submitter->registration_letter_name }} · <a href="{{ route('admin.submitters.letter', $submitter) }}" target="_blank" rel="noopener">Xem</a> · <a href="{{ route('admin.submitters.letter', [$submitter, 'download' => 1]) }}">Tải về</a>@else Chưa nộp @endif</dd></div>
        </dl>
    </section>
    <section class="submitter-account-card">
        <div class="table-wrap"><table class="submitter-account-table">
            <thead><tr><th>Mã</th><th>Dự án</th><th>Cuộc thi</th><th>Trạng thái</th></tr></thead>
            <tbody>
            @forelse($projects as $project)
                <tr><td>{{ $project->code }}</td><td><b>{{ $project->title }}</b></td><td>{{ $project->competition }}</td><td>{{ \App\Services\ProjectActivityLog::STATUSES[$project->status] ?? $project->status }}</td></tr>
            @empty
                <tr><td colspan="4">Tài khoản chưa có dự án nào.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
    <div class="submitter-edit-actions"><a href="{{ route('admin.submitters.edit', $submitter) }}"><i class="fa-regular fa-pen-to-square"></i> Sửa tài khoản</a></div>
</div>
@endsection
