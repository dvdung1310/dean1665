@extends('layouts.admin')
@section('title','Danh mục tin tức')
@section('content')

<div class="role-stats">
    <article>
        <span class="role-stat-icon blue"><i class="fa-solid fa-folder-tree"></i></span>
        <div><strong>{{ $total }}</strong><b>Tổng danh mục</b><small>Tất cả danh mục tin tức</small></div>
    </article>
    <article>
        <span class="role-stat-icon green"><i class="fa-solid fa-circle-check"></i></span>
        <div><strong>{{ $active }}</strong><b>Đang hiện</b><small>Danh mục kích hoạt</small></div>
    </article>
    <article>
        <span class="role-stat-icon amber"><i class="fa-solid fa-folder"></i></span>
        <div><strong>{{ $parents }}</strong><b>Danh mục gốc</b><small>Không có danh mục cha</small></div>
    </article>
</div>

<section class="role-filter-card">
    <div class="role-filter-head">
        <div>
            <h1>Danh mục tin tức</h1>
            <p>Quản lý danh mục đa cấp để phân loại bài viết.</p>
        </div>
        <a class="role-add-btn" href="{{ route('admin.news-categories.create') }}">
            <i class="fa-solid fa-plus"></i> Thêm danh mục
        </a>
    </div>
    <form class="role-filters" method="get" action="{{ route('admin.news-categories.index') }}">
        <label class="role-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input name="q" value="{{ $q ?? '' }}" placeholder="Tìm theo tên danh mục...">
        </label>
        <button class="role-filter-submit" type="submit"><i class="fa-solid fa-sliders"></i> Lọc</button>
        @if($q)
        <a class="role-filter-reset" href="{{ route('admin.news-categories.index') }}">
            <i class="fa-solid fa-rotate-left"></i> Đặt lại
        </a>
        @endif
    </form>
</section>

<section class="role-table-card">
    <div class="role-result-bar">
        <span>Hiển thị <b>{{ $categories->firstItem() ?? 0 }}–{{ $categories->lastItem() ?? 0 }}</b> trong <b>{{ $categories->total() }}</b> danh mục</span>
    </div>
    <div class="table-wrap">
        <table class="role-table">
            <thead>
                <tr>
                    <th class="role-index">STT</th>
                    <th>Tên danh mục</th>
                    <th>Danh mục cha</th>
                    <th>Slug</th>
                    <th style="width:90px;text-align:center;">Thứ tự</th>
                    <th style="width:110px;">Trạng thái</th>
                    <th class="role-actions-head">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                <tr>
                    <td class="role-index">{{ ($categories->firstItem() ?? 1) + $loop->index }}</td>
                    <td>
                        <div class="role-identity">
                            <div>
                                <b>{{ $category->name }}</b>
                                <small>{{ $category->slug }}</small>
                            </div>
                        </div>
                    </td>
                    <td>
                        @if($category->parent)
                            <span style="display:inline-flex;align-items:center;gap:6px;">
                                <i class="fa-solid fa-turn-down-right" style="color:#999;font-size:11px;"></i>
                                {{ $category->parent->name }}
                            </span>
                        @else
                            <span style="color:#999;font-size:12px;">—</span>
                        @endif
                    </td>
                    <td><code style="font-size:11px;color:#999;background:#f5f5f5;padding:3px 8px;border-radius:3px;">{{ $category->slug }}</code></td>
                    <td style="text-align:center;color:#666;">{{ $category->sort_order }}</td>
                    <td>
                        <span class="badge {{ $category->is_active ? 'on' : 'off' }}">
                            {{ $category->is_active ? 'Kích hoạt' : 'Ẩn' }}
                        </span>
                    </td>
                    <td>
                        <div class="role-actions">
                            <a href="{{ route('admin.news-categories.edit', $category) }}" title="Sửa">
                                <i class="fa-regular fa-pen-to-square"></i>
                            </a>
                            <form method="post" action="{{ route('admin.news-categories.destroy', $category) }}"
                                onsubmit="return confirm('Xóa danh mục {{ addslashes($category->name) }}? Danh mục con sẽ được chuyển lên cấp cha.')">
                                @csrf @method('delete')
                                <button title="Xóa"><i class="fa-regular fa-trash-can"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7">
                        <div class="role-empty">
                            <i class="fa-solid fa-folder-open"></i>
                            <b>Chưa có danh mục nào</b>
                            <span>Nhấn "Thêm danh mục" để tạo danh mục đầu tiên.</span>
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
