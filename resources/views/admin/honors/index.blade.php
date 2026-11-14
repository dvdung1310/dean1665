@extends('layouts.admin')
@section('title','Quản lý Vinh danh')
@section('content')
<div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 30px; padding: 20px; background: white; border-radius: 8px;">
    <div>
        <h1 style="margin: 0 0 8px 0; font-size: 28px;">Quản lý Vinh danh</h1>
        <p style="margin: 0; color: #666; font-size: 14px;">Danh sách cá nhân, tập thể, dự án được vinh danh</p>
    </div>
    <a href="{{ route('admin.honors.create') }}" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; background: linear-gradient(135deg,#2366d8,#347cf0); color: white; border-radius: 6px; font-weight: 600; text-decoration: none; white-space: nowrap;">
        <i class="fa-solid fa-plus"></i> Thêm mới
    </a>
</div>

@if(session('success'))
<div class="alert success">{{ session('success') }}</div>
@endif

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width: 80px">Hình ảnh</th>
                    <th>Tiêu đề</th>
                    <th style="width: 120px">Loại</th>
                    <th style="width: 80px">Năm</th>
                    <th style="width: 100px">Thứ tự</th>
                    <th style="width: 100px">Trạng thái</th>
                    <th style="width: 150px"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($honors as $honor)
                <tr>
                    <td>
                        @if($honor->image)
                        <img src="{{ $honor->image->url }}" alt="{{ $honor->title }}" style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;">
                        @else
                        <div style="width: 60px; height: 60px; background: #eee; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                            <i class="fa-regular fa-image" style="color: #999;"></i>
                        </div>
                        @endif
                    </td>
                    <td>
                        <b>{{ $honor->title }}</b>
                        @if($honor->description)
                        <small style="display: block; color: #666; margin-top: 4px;">{{ Str::limit($honor->description, 60) }}</small>
                        @endif
                    </td>
                    <td>
                        @php
                            $bgColor = $honor->honorType->color ?? '#2366d8';
                            // Tính luminance để chọn màu text phù hợp
                            $hex = ltrim($bgColor, '#');
                            $r = hexdec(substr($hex, 0, 2));
                            $g = hexdec(substr($hex, 2, 2));
                            $b = hexdec(substr($hex, 4, 2));
                            $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
                            $textColor = $luminance > 0.5 ? '#000' : '#fff';
                        @endphp
                        <span style="display: inline-block; padding: 6px 12px; background: {{ $bgColor }} !important; color: {{ $textColor }} !important; border-radius: 4px; font-size: 12px; font-weight: 600; opacity: 1 !important;">
                            {{ $honor->honorType->name ?? 'N/A' }}
                        </span>
                    </td>
                    <td><b>{{ $honor->year }}</b></td>
                    <td style="text-align: center;">{{ $honor->sort_order }}</td>
                    <td>
                        <span class="badge {{ $honor->is_active ? 'on' : 'off' }}">
                            {{ $honor->is_active ? 'Kích hoạt' : 'Ẩn' }}
                        </span>
                    </td>
                    <td class="actions">
                        <a href="{{ route('admin.honors.individuals.index', $honor) }}" title="Quản lý danh sách cá nhân">
                            <i class="fa-solid fa-users"></i> Danh sách
                        </a>
                        <a href="{{ route('admin.honors.edit', $honor) }}">Sửa</a>
                        <form action="{{ route('admin.honors.destroy', $honor) }}" method="post" style="display: inline;" onsubmit="return confirm('Bạn có chắc muốn xóa?')">
                            @csrf
                            @method('delete')
                            <button type="submit" class="link-btn danger">Xóa</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="empty">Chưa có vinh danh nào.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $honors->links() }}
</section>
@endsection
