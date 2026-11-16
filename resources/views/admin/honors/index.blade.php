@extends('layouts.admin')
@section('title','Quản lý Vinh danh')
@section('content')

@if(session('success'))
<div class="admin-flash success" data-admin-flash><i class="fa-solid fa-circle-check"></i><span>{{ session('success') }}</span><button type="button" aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button></div>
@endif

<section class="role-filter-card">
    <div class="role-filter-head">
        <div><h1>Danh sách Vinh danh</h1><p>Quản lý cá nhân, tập thể, dự án được vinh danh.</p></div>
        <a class="role-add-btn" href="{{ route('admin.honors.create') }}"><i class="fa-solid fa-plus"></i> Thêm mới</a>
    </div>
    <form class="role-filters" method="get" action="{{ route('admin.honors.index') }}">
        <label class="role-select"><i class="fa-solid fa-layer-group"></i>
            <select name="type">
                <option value="">Tất cả loại</option>
                @foreach($honorTypes as $type)
                    <option value="{{ $type->id }}" @selected(($filters['type'] ?? '') == $type->id)>{{ $type->name }}</option>
                @endforeach
            </select>
            <i class="fa-solid fa-chevron-down"></i>
        </label>
        <label class="role-select"><i class="fa-solid fa-calendar"></i>
            <select name="year">
                <option value="">Tất cả năm</option>
                @foreach($years as $y)
                    <option value="{{ $y }}" @selected(($filters['year'] ?? '') == $y)>{{ $y }}</option>
                @endforeach
            </select>
            <i class="fa-solid fa-chevron-down"></i>
        </label>
        <label class="role-search"><i class="fa-solid fa-magnifying-glass"></i><input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tìm theo tiêu đề..."></label>
        <button class="role-filter-submit" type="submit"><i class="fa-solid fa-sliders"></i> Lọc</button>
        @if(array_filter($filters))<a class="role-filter-reset" href="{{ route('admin.honors.index') }}"><i class="fa-solid fa-rotate-left"></i> Đặt lại</a>@endif
    </form>
</section>

<section class="role-table-card">
    <div class="role-result-bar">
        <span>Hiển thị <b>{{ $honors->firstItem() ?? 0 }}–{{ $honors->lastItem() ?? 0 }}</b> trong <b>{{ $honors->total() }}</b> mục</span>
        @if(array_filter($filters))<small>Kết quả đã được lọc</small>@endif
    </div>
    <div class="table-wrap">
        <table class="role-table">
            <thead>
                <tr>
                    <th style="width: 80px">Hình ảnh</th>
                    <th>Tiêu đề</th>
                    <th style="width: 120px">Loại</th>
                    <th style="width: 80px">Năm</th>
                    <th style="width: 90px; text-align:center;">Thứ tự</th>
                    <th style="width: 110px">Trạng thái</th>
                    <th class="role-actions-head" style="width: 160px">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($honors as $honor)
                <tr>
                    <td>
                        @if($honor->image)
                            <img src="{{ $honor->image->url }}" alt="{{ $honor->title }}" style="width: 56px; height: 56px; object-fit: cover; border-radius: 7px;">
                        @else
                            <div style="width: 56px; height: 56px; background: #f1f4f8; border-radius: 7px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-regular fa-image" style="color: #aaa;"></i>
                            </div>
                        @endif
                    </td>
                    <td>
                        <b>{{ $honor->title }}</b>
                        @if($honor->description)
                            <small style="display: block; color: #666; margin-top: 3px;">{{ Str::limit($honor->description, 60) }}</small>
                        @endif
                    </td>
                    <td>
                        @php
                            $bgColor = $honor->honorType->color ?? '#2366d8';
                            $hex = ltrim($bgColor, '#');
                            $r = hexdec(substr($hex, 0, 2));
                            $g = hexdec(substr($hex, 2, 2));
                            $b = hexdec(substr($hex, 4, 2));
                            $textColor = ((0.299*$r + 0.587*$g + 0.114*$b)/255) > 0.5 ? '#000' : '#fff';
                        @endphp
                        <span style="display:inline-block;padding:5px 11px;background:{{ $bgColor }};color:{{ $textColor }};border-radius:4px;font-size:12px;font-weight:600;">
                            {{ $honor->honorType->name ?? 'N/A' }}
                        </span>
                    </td>
                    <td><b>{{ $honor->year }}</b></td>
                    <td style="text-align:center;">{{ $honor->sort_order }}</td>
                    <td>
                        <span class="badge {{ $honor->is_active ? 'on' : 'off' }}">
                            {{ $honor->is_active ? 'Kích hoạt' : 'Ẩn' }}
                        </span>
                    </td>
                    <td>
                        <div class="role-actions">
                            <a href="{{ route('admin.honors.individuals.index', $honor) }}" title="Danh sách cá nhân"><i class="fa-solid fa-users"></i></a>
                            <a href="{{ route('admin.honors.edit', $honor) }}" title="Sửa"><i class="fa-regular fa-pen-to-square"></i></a>
                            <form method="post" action="{{ route('admin.honors.destroy', $honor) }}" onsubmit="return confirm('Xóa vinh danh {{ addslashes($honor->title) }}?')">
                                @csrf @method('delete')
                                <button title="Xóa"><i class="fa-regular fa-trash-can"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7"><div class="role-empty"><i class="fa-solid fa-award"></i><b>Không tìm thấy vinh danh nào</b><span>Hãy thay đổi điều kiện lọc hoặc thêm mới.</span></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($honors->hasPages())<div class="role-pagination">{{ $honors->links() }}</div>@endif
</section>
@endsection
