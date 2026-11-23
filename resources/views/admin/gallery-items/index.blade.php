@extends('layouts.admin')
@section('title', 'Ảnh trong danh mục - ' . $galleryCategory->title)
@section('content')

<section class="role-filter-card">
    <div class="role-filter-head">
        <div>
            <h1>{{ $galleryCategory->title }}</h1>
            <p>Quản lý ảnh trong danh mục này.</p>
        </div>
        <div style="display:flex;gap:10px;">
            <a class="btn secondary" href="{{ route('admin.gallery-categories.index') }}">
                <i class="fa-solid fa-arrow-left"></i> Quay lại
            </a>
            <a class="role-add-btn" href="{{ route('admin.gallery-categories.items.create', $galleryCategory) }}">
                <i class="fa-solid fa-plus"></i> Thêm ảnh
            </a>
        </div>
    </div>
</section>

<section class="role-table-card">
    <div class="role-result-bar">
        <span>Hiển thị <b>{{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }}</b> trong <b>{{ $items->total() }}</b> ảnh</span>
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
                @forelse($items as $item)
                <tr>
                    <td class="role-index">{{ ($items->firstItem() ?? 1) + $loop->index }}</td>
                    <td>
                        @if($item->image)
                            <img src="{{ $item->image->url }}" alt="{{ $item->title }}"
                                style="width:56px;height:56px;object-fit:cover;border-radius:7px;display:block;">
                        @else
                            <div style="width:56px;height:56px;background:#f1f4f8;border-radius:7px;display:flex;align-items:center;justify-content:center;">
                                <i class="fa-regular fa-image" style="color:#aaa;"></i>
                            </div>
                        @endif
                    </td>
                    <td><b>{{ $item->title }}</b></td>
                    <td style="text-align:center;">{{ $item->sort_order }}</td>
                    <td>
                        <span class="badge {{ $item->is_active ? 'on' : 'off' }}">
                            {{ $item->is_active ? 'Kích hoạt' : 'Ẩn' }}
                        </span>
                    </td>
                    <td>
                        <div class="role-actions">
                            <a href="{{ route('admin.gallery-categories.items.edit', [$galleryCategory, $item]) }}" title="Sửa">
                                <i class="fa-regular fa-pen-to-square"></i>
                            </a>
                            <form method="post" action="{{ route('admin.gallery-categories.items.destroy', [$galleryCategory, $item]) }}"
                                onsubmit="return confirm('Xóa ảnh {{ addslashes($item->title) }}?')">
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
                            <b>Chưa có ảnh nào</b>
                            <span>Nhấn "Thêm ảnh" để thêm ảnh vào danh mục này.</span>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($items->hasPages())
        <div class="role-pagination">{{ $items->links() }}</div>
    @endif
</section>
@endsection
