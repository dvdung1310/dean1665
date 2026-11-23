@extends('layouts.admin')
@section('title','Danh mục hình ảnh')
@section('content')

<section class="role-filter-card">
    <div class="role-filter-head">
        <div>
            <h1>Danh mục hình ảnh</h1>
            <p>Quản lý các danh mục để phân loại hình ảnh trên website.</p>
        </div>
        <a class="role-add-btn" href="{{ route('admin.gallery-categories.create') }}">
            <i class="fa-solid fa-plus"></i> Thêm mới
        </a>
    </div>
    <form class="role-filters" method="get" action="{{ route('admin.gallery-categories.index') }}">
        <label class="role-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tìm theo tiêu đề...">
        </label>
        <button class="role-filter-submit" type="submit"><i class="fa-solid fa-sliders"></i> Lọc</button>
        @if($filters['q'] ?? null)
            <a class="role-filter-reset" href="{{ route('admin.gallery-categories.index') }}">
                <i class="fa-solid fa-rotate-left"></i> Đặt lại
            </a>
        @endif
    </form>
</section>

<section class="role-table-card">
    <div class="role-result-bar">
        <span>Hiển thị <b>{{ $categories->firstItem() ?? 0 }}–{{ $categories->lastItem() ?? 0 }}</b> trong <b>{{ $categories->total() }}</b> danh mục</span>
        @if($filters['q'] ?? null)<small>Kết quả đã được lọc</small>@endif
    </div>
    <div class="table-wrap">
        <table class="role-table">
            <thead>
                <tr>
                    <th class="role-index">STT</th>
                    <th style="width:80px">Hình ảnh</th>
                    <th>Tiêu đề</th>
                    <th style="width:100px;text-align:center">Thứ tự</th>
                    <th style="width:110px">Trạng thái</th>
                    <th class="role-actions-head">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                <tr>
                    <td class="role-index">{{ ($categories->firstItem() ?? 1) + $loop->index }}</td>
                    <td>
                        @if($category->image)
                            <img src="{{ $category->image->url }}" alt="{{ $category->title }}"
                                style="width:56px;height:56px;object-fit:cover;border-radius:7px;display:block;">
                        @else
                            <div style="width:56px;height:56px;background:#f1f4f8;border-radius:7px;display:flex;align-items:center;justify-content:center;">
                                <i class="fa-regular fa-image" style="color:#aaa;"></i>
                            </div>
                        @endif
                    </td>
                    <td><b>{{ $category->title }}</b></td>
                    <td style="text-align:center;">{{ $category->sort_order }}</td>
                    <td>
                        <span class="badge {{ $category->is_active ? 'on' : 'off' }}">
                            {{ $category->is_active ? 'Kích hoạt' : 'Ẩn' }}
                        </span>
                    </td>
                    <td>
                        <div class="role-actions">
                            <a href="{{ route('admin.gallery-categories.items.index', $category) }}" title="Danh sách ảnh"><i class="fa-solid fa-images"></i></a>
                            <a href="{{ route('admin.gallery-categories.edit', $category) }}" title="Sửa">
                                <i class="fa-regular fa-pen-to-square"></i>
                            </a>
                            <form method="post" action="{{ route('admin.gallery-categories.destroy', $category) }}"
                                onsubmit="return confirm('Xóa danh mục {{ addslashes($category->title) }}?')">
                                @csrf @method('delete')
                                <button title="Xóa"><i class="fa-regular fa-trash-can"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6">
                        <div class="role-empty">
                            <i class="fa-regular fa-images"></i>
                            <b>Chưa có danh mục nào</b>
                            <span>Nhấn "Thêm mới" để tạo danh mục hình ảnh đầu tiên.</span>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($categories->hasPages())
        <div class="role-pagination">{{ $categories->links() }}</div>
    @endif
</section>
@endsection
