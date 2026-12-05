@extends('layouts.admin')
@section('title','Thư viện ảnh')
@section('content')
<div class="admin-media-page">
    @if(session('error'))<div class="alert error" role="alert">{{ session('error') }}</div>@endif

    <form class="panel upload media-upload-panel" method="post" enctype="multipart/form-data" action="{{ route('admin.media.store') }}">
        @csrf
        <div class="media-upload-copy">
            <b><i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i> Tải ảnh mới</b>
            <p>Có thể chọn nhiều ảnh. Tối đa 5 MB/ảnh.</p>
        </div>
        <input type="file" name="files[]" accept="image/*" aria-label="Chọn ảnh để tải lên" multiple required>
        <input type="text" name="alt_text" maxlength="180" aria-label="Mô tả ảnh tải lên" placeholder="Mô tả ảnh (không bắt buộc)">
        <button class="btn" type="submit">Tải lên</button>
    </form>

    <div class="media-result-bar">
        <span>Hiển thị {{ $media->firstItem() ?? 0 }}–{{ $media->lastItem() ?? 0 }} trong {{ $media->total() }} ảnh</span>
        <form method="get" class="media-page-size">
            <label>Mỗi trang
                <select name="per_page" onchange="this.form.submit()">
                    @foreach([12,20,40,60] as $size)
                        <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }} ảnh</option>
                    @endforeach
                </select>
            </label>
        </form>
    </div>

    <div class="media-library">
        @forelse($media as $image)
            <article class="media-asset" aria-label="{{ $image->name }}">
                <a class="media-asset-preview" href="{{ $image->url }}" target="_blank" rel="noopener" aria-label="Xem ảnh {{ $image->name }} trong thẻ mới">
                    <img src="{{ $image->url }}" alt="{{ $image->alt_text ?? $image->name }}" loading="lazy" decoding="async">
                </a>
                <div class="media-asset-meta">
                    <span>{{ strtoupper(pathinfo($image->file_name, PATHINFO_EXTENSION)) }}</span>
                    <span>{{ number_format($image->size / 1024) }} KB</span>
                </div>
                <div class="media-asset-url">
                    <input type="url" value="{{ $image->url }}" title="{{ $image->url }}" aria-label="Đường dẫn ảnh" readonly>
                    <button type="button" title="Sao chép đường dẫn" aria-label="Sao chép đường dẫn ảnh" hidden>
                        <i class="fa-regular fa-copy" aria-hidden="true"></i>
                    </button>
                    <span class="media-copy-status" role="status"></span>
                </div>
                <form id="edit-media-{{ $image->id }}" class="media-asset-edit" method="post" action="{{ route('admin.media.update', $image) }}">
                    @csrf
                    @method('put')
                    <input type="text" name="name" value="{{ $image->name }}" aria-label="Tên ảnh" placeholder="Tên ảnh" maxlength="150" required>
                    <input type="text" name="alt_text" value="{{ $image->alt_text }}" aria-label="Mô tả ảnh" placeholder="Mô tả ảnh" maxlength="180">
                </form>
                <div class="media-asset-actions">
                    <button type="submit" form="edit-media-{{ $image->id }}">Lưu</button>
                    <form method="post" action="{{ route('admin.media.destroy', $image) }}" onsubmit="return confirm('Bạn chắc chắn muốn xóa ảnh này?')">
                        @csrf
                        @method('delete')
                        <button type="submit" class="danger">Xóa ảnh</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="media-empty">Thư viện chưa có ảnh.</p>
        @endforelse
    </div>

    @if($media->hasPages())
        <div class="media-pagination">{{ $media->onEachSide(1)->links() }}</div>
    @endif
</div>
@endsection
