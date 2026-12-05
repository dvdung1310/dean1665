@extends('layouts.admin')
@section('title',$competition->name)
@section('content')
<div class="competition-detail-head">@if($competition->image)<img src="{{ $competition->image->url }}" alt="">@endif<div><span>QUẢN LÝ CUỘC THI</span><h1>{{ $competition->name }}</h1><p><i class="fa-regular fa-calendar"></i> Nhận bài từ {{ $competition->submission_starts_at->format('d/m/Y H:i') }} đến {{ $competition->submission_ends_at->format('d/m/Y H:i') }}</p><small class="competition-db-status"><i class="fa-solid fa-database"></i> Nhóm bảng riêng: <code>{{ $competition->table_prefix }}*</code> · Khởi tạo {{ $competition->tables_provisioned_at?->format('d/m/Y H:i') }}</small></div><a href="{{ route('admin.competitions.edit',$competition) }}"><i class="fa-regular fa-pen-to-square"></i> Sửa thông tin</a></div>
@if($competition->description)<div class="competition-description">{{ $competition->description }}</div>@endif
<div class="competition-config-grid">
<section class="competition-config-card"><div class="competition-config-title"><div><h2>Tệp dự thi</h2><p>Thuyết minh PDF 20 MB; video MP4 tối đa 3 phút, 500 MB, tối thiểu 720p; công văn PDF 50 MB.</p></div></div><p>Minh chứng bổ sung: tối đa <b>{{ \App\Support\SubmissionFiles::evidenceMax($competition) }} tệp</b>, tổng <b>{{ $competition->evidence_total_mb ?? 50 }} MB</b>.</p><a href="{{ route('admin.competitions.edit',$competition) }}">Điều chỉnh giới hạn minh chứng</a></section>
<section class="competition-config-card"><div class="competition-config-title"><div><h2>Lĩnh vực dự thi</h2><p>Danh mục được chọn khi nộp dự án.</p></div><b>{{ $competition->categories->count() }}</b></div><form method="post" action="{{ route('admin.competitions.categories.store',$competition) }}">@csrf<input name="name" placeholder="Tên lĩnh vực mới" required><input name="description" placeholder="Mô tả ngắn (không bắt buộc)"><button type="submit"><i class="fa-solid fa-plus"></i> Thêm</button></form><div class="competition-items">@forelse($competition->categories as $item)<article><div><b>{{ $item->name }}</b>@if($item->description)<small>{{ $item->description }}</small>@endif</div><form method="post" action="{{ route('admin.competitions.categories.destroy',[$competition,$item]) }}" onsubmit="return confirm('Xóa lĩnh vực này?')">@csrf @method('delete')<button><i class="fa-regular fa-trash-can"></i></button></form></article>@empty<p>Chưa có lĩnh vực dự thi.</p>@endforelse</div></section>
<section class="competition-config-card">
    <div class="competition-config-title">
        <div><h2>Đối tượng dự thi</h2><p>Hạn mức tính theo từng đơn vị trong từng khối. Để trống nếu không giới hạn.</p></div>
        <b>{{ $competition->audiences->count() }}</b>
    </div>
    <form method="post" action="{{ route('admin.competitions.audiences.store', $competition) }}">
        @csrf
        <input name="name" placeholder="Tên đối tượng mới" required>
        <input name="description" placeholder="Mô tả ngắn (không bắt buộc)">
        <button type="submit"><i class="fa-solid fa-plus"></i> Thêm</button>
    </form>
    @foreach(['project_limit', 'extended_project_limit'] as $field)
        @error($field)<p role="alert">{{ $message }}</p>@enderror
    @endforeach
    <div class="competition-items">
        @forelse($competition->audiences as $item)
            <article>
                <div><b>{{ $item->name }}</b>@if($item->description)<small>{{ $item->description }}</small>@endif</div>
                <form method="post" action="{{ route('admin.competitions.audiences.destroy', [$competition, $item]) }}" onsubmit="return confirm('Xóa đối tượng này?')">
                    @csrf @method('delete')
                    <button type="submit" aria-label="Xóa {{ $item->name }}"><i class="fa-regular fa-trash-can"></i></button>
                </form>
            </article>
            <form method="post" action="{{ route('admin.competitions.audiences.quota', [$competition, $item]) }}" class="competition-quota-form">
                @csrf @method('patch')
                <label>Tối đa mỗi đơn vị
                    <input type="number" name="project_limit" min="1" max="65535" value="{{ $item->project_limit }}" placeholder="Không giới hạn">
                </label>
                @if($item->isSchoolAudience())
                    <label>Hạn mức mở rộng (Hà Nội, TP. Hồ Chí Minh)
                        <input type="number" name="extended_project_limit" min="1" max="65535" value="{{ $item->extended_project_limit }}" placeholder="Dùng mức chung">
                    </label>
                @endif
                <button type="submit">Lưu hạn mức</button>
            </form>
        @empty
            <p>Chưa có đối tượng dự thi.</p>
        @endforelse
    </div>
</section>
@include('admin.competitions.institution-directory')
<section class="competition-config-card competition-round-card"><div class="competition-config-title"><div><h2>Các vòng thi</h2><p>Danh sách vòng dùng để phân loại dự án.</p></div><b>{{ $rounds->count() }}</b></div><form class="competition-round-form" method="post" action="{{ route('admin.competitions.rounds.store',$competition) }}">@csrf<input name="name" placeholder="Tên vòng thi mới" required><button type="submit"><i class="fa-solid fa-plus"></i> Thêm</button></form><div class="competition-items">@forelse($rounds as $round)<article><div><b>{{ $round->name }}</b></div>@if(in_array($round->name, \App\Services\CompetitionTableManager::DEFAULT_ROUNDS, true))<small>Mặc định</small>@else<form method="post" action="{{ route('admin.competitions.rounds.destroy',[$competition,$round->id]) }}" onsubmit="return confirm('Xóa vòng thi này? Các dữ liệu chấm điểm thuộc vòng cũng sẽ bị xóa.')">@csrf @method('delete')<button type="submit" title="Xóa vòng"><i class="fa-regular fa-trash-can"></i></button></form>@endif</article>@empty<p>Chưa có vòng thi.</p>@endforelse</div></section>
</div>
@if(auth()->user()->hasCompetitionPermission($competition, 'submissions.rounds.manage'))
    <form class="competition-delete" method="post" action="{{ route('admin.competitions.destroy',$competition) }}" onsubmit="return confirm('Xóa cuộc thi và toàn bộ lĩnh vực, đối tượng liên quan?')">@csrf @method('delete')<button><i class="fa-regular fa-trash-can"></i> Xóa cuộc thi</button></form>
@endif
@endsection
