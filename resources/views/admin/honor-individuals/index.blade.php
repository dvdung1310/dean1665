@extends('layouts.admin')
@section('title', 'Quản lý danh sách - ' . $honor->title)
@section('content')
<div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 30px; padding: 20px; background: white; border-radius: 8px;">
    <div>
        <h1 style="margin: 0 0 8px 0; font-size: 28px;">Danh sách {{ $honor->honorType->name }}</h1>
        <p style="margin: 0; color: #666; font-size: 14px;">
            {{ $honor->title }} - Năm {{ $honor->year }}
        </p>
    </div>
    <div style="display: flex; gap: 12px;">
        <a href="{{ route('admin.honors.index') }}" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; background: #6c757d; color: white; border-radius: 6px; font-weight: 600; text-decoration: none; white-space: nowrap;">
            <i class="fa-solid fa-arrow-left"></i> Quay lại
        </a>
        <a href="{{ route('admin.honors.individuals.create', $honor) }}" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; background: linear-gradient(135deg,#0b3d91, #0b3d91); color: white; border-radius: 6px; font-weight: 600; text-decoration: none; white-space: nowrap;">
            <i class="fa-solid fa-plus"></i> Thêm người
        </a>
    </div>
</div>

@if(session('success'))
<div class="alert success">{{ session('success') }}</div>
@endif

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width: 80px">Ảnh</th>
                    <th>Họ tên</th>
                    <th style="width: 200px">Tiêu đề phụ</th>
                    <th style="width: 100px">Thứ tự</th>
                    <th style="width: 100px">Trạng thái</th>
                    <th style="width: 150px"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($individuals as $individual)
                <tr>
                    <td>
                        @if($individual->image)
                        <img src="{{ $individual->image->url }}" alt="{{ $individual->name }}" style="width: 60px; height: 60px; object-fit: cover; border-radius: 50%;">
                        @else
                        <div style="width: 60px; height: 60px; background: #eee; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="fa-solid fa-user" style="color: #999;"></i>
                        </div>
                        @endif
                    </td>
                    <td>
                        <b>{{ $individual->name }}</b>
                        @if($individual->detail)
                        <small style="display: block; color: #666; margin-top: 4px;">{{ Str::limit(strip_tags($individual->detail), 80) }}</small>
                        @endif
                    </td>
                    <td>{{ $individual->position ?: '-' }}</td>
                    <td style="text-align: center;">{{ $individual->sort_order }}</td>
                    <td>
                        <span class="badge {{ $individual->is_active ? 'on' : 'off' }}">
                            {{ $individual->is_active ? 'Hiển thị' : 'Ẩn' }}
                        </span>
                    </td>
                    <td class="actions">
                        <a href="{{ route('admin.honors.individuals.edit', [$honor, $individual]) }}">Sửa</a>
                        <form action="{{ route('admin.honors.individuals.destroy', [$honor, $individual]) }}" method="post" style="display: inline;" onsubmit="return confirm('Bạn có chắc muốn xóa?')">
                            @csrf
                            @method('delete')
                            <button type="submit" class="link-btn danger">Xóa</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="empty">Chưa có người nào trong danh sách này.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $individuals->links() }}
</section>
@endsection
