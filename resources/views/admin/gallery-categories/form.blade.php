@extends('layouts.admin')
@section('title', $category->exists ? 'Sửa danh mục hình ảnh' : 'Thêm danh mục hình ảnh')
@section('content')

<div class="honor-form-head">
    <div>
        <h1>{{ $category->exists ? 'Sửa danh mục hình ảnh' : 'Thêm danh mục hình ảnh' }}</h1>
        <p>{{ $category->exists ? 'Cập nhật thông tin danh mục' : 'Tạo danh mục để nhóm các album hình ảnh.' }}</p>
    </div>
    <a href="{{ route('admin.gallery-categories.index') }}" class="honor-back-btn"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
</div>

<form method="post"
    action="{{ $category->exists ? route('admin.gallery-categories.update', $category) : route('admin.gallery-categories.store') }}"
    class="admin-form honor-form">
    @csrf
    @if($category->exists) @method('put') @endif

    <div class="honor-form-layout">

        {{-- Cột trái --}}
        <section class="honor-card">
            <h2><i class="fa-solid fa-circle-info"></i> Thông tin danh mục</h2>
            <div class="honor-grid">
                <label class="honor-field full @error('title') has-error @enderror">
                    <span>Tiêu đề <b>*</b></span>
                    <input type="text" name="title" value="{{ old('title', $category->title) }}"
                        maxlength="255" required placeholder="Nhập tiêu đề danh mục...">
                    @error('title')<small class="honor-error">{{ $message }}</small>@enderror
                </label>
            </div>
        </section>

        {{-- Cột phải --}}
        <aside class="honor-side">
            <section class="honor-card">
                <h2><i class="fa-regular fa-image"></i> Hình ảnh đại diện</h2>
                <input id="featured-image-id" type="hidden" name="image_id"
                    value="{{ old('image_id', $category->image_id) }}">
                <div id="featured-preview" class="featured-preview honor-preview {{ $category->image ? 'has-image' : '' }}">
                    @if($category->image)
                        <img src="{{ $category->image->url }}" alt="{{ $category->title }}">
                    @else
                        <i class="fa-regular fa-image"></i>
                        <span>Chọn hình ảnh</span>
                    @endif
                </div>
                <div class="honor-image-actions">
                    <button type="button" class="media-modal-open">
                        {{ $category->image ? 'Thay đổi ảnh' : 'Chọn ảnh' }}
                    </button>
                    <button type="button" id="remove-featured" class="honor-remove-image" {{ $category->image ? '' : 'hidden' }}>
                        <i class="fa-solid fa-trash"></i> Xóa ảnh
                    </button>
                </div>
                @error('image_id')<small class="honor-error">{{ $message }}</small>@enderror
            </section>

            <section class="honor-card">
                <h2><i class="fa-solid fa-eye"></i> Hiển thị</h2>
                <label class="honor-field @error('sort_order') has-error @enderror">
                    <span>Thứ tự sắp xếp</span>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" min="0">
                    <small class="honor-hint">Số nhỏ hơn hiển thị trước</small>
                    @error('sort_order')<small class="honor-error">{{ $message }}</small>@enderror
                </label>
                <label class="honor-switch">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true))>
                    <span class="honor-switch-track"></span>
                    <span class="honor-switch-label">Kích hoạt hiển thị</span>
                </label>
            </section>

            <div class="honor-form-actions">
                <a href="{{ route('admin.gallery-categories.index') }}">Hủy</a>
                <button type="submit"><i class="fa-solid fa-check"></i> {{ $category->exists ? 'Cập nhật' : 'Tạo mới' }}</button>
            </div>
        </aside>
    </div>
</form>

{{-- Media Modal --}}
<div id="media-modal" class="media-modal" data-upload-url="{{ route('admin.media.upload') }}" aria-hidden="true">
    <div class="media-modal-backdrop" data-close-media></div>
    <section class="media-modal-dialog" role="dialog" aria-modal="true" aria-label="Chọn hình ảnh">
        <header>
            <div><h2>Chọn hình ảnh</h2><p>Tải ảnh mới hoặc chọn ảnh đã có trong thư viện.</p></div>
            <button type="button" data-close-media aria-label="Đóng">×</button>
        </header>
        <div class="media-tabs">
            <button class="active" type="button" data-media-tab="library">Thư viện ảnh</button>
            <button type="button" data-media-tab="upload">Tải ảnh mới</button>
        </div>
        <div class="media-tab-pane active" data-media-pane="library">
            <div id="modal-media-grid" class="modal-media-grid">
                @foreach($media as $image)
                <button type="button"
                    class="modal-media-item {{ old('image_id', $category->image_id) == $image->id ? 'selected' : '' }}"
                    data-media-id="{{ $image->id }}"
                    data-media-url="{{ $image->url }}"
                    data-media-name="{{ $image->name }}">
                    <img src="{{ $image->url }}" alt="{{ $image->alt_text }}">
                    <span>{{ $image->name }}</span>
                </button>
                @endforeach
            </div>
        </div>
        <div class="media-tab-pane" data-media-pane="upload">
            <input id="featured-upload" type="file" accept="image/*" style="display:none;">
            <div class="wp-upload-box"
                style="border:2px dashed #ddd;border-radius:8px;padding:40px;text-align:center;cursor:pointer;background:#f9f9f9;"
                onclick="document.getElementById('featured-upload').click();">
                <i class="fa-solid fa-cloud-arrow-up" style="font-size:48px;color:#999;display:block;margin-bottom:16px;"></i>
                <p style="margin:0;color:#666;">Kéo thả ảnh vào đây hoặc click để chọn file</p>
                <small style="color:#999;display:block;margin-top:8px;">Hỗ trợ: JPG, PNG, GIF (tối đa 5MB)</small>
            </div>
            <div id="upload-progress" class="upload-progress" hidden
                style="margin-top:16px;padding:12px;background:#e7f4e9;border-radius:4px;color:#236436;">
                <i class="fa-solid fa-spinner fa-spin"></i> Đang tải ảnh lên...
            </div>
        </div>
        <footer>
            <p id="selected-media-name" style="flex:1;font-size:13px;color:#666;">Chưa chọn ảnh</p>
            <button type="button" class="btn" id="confirm-featured" disabled>Chọn ảnh này</button>
            <button type="button" class="btn secondary" data-close-media>Hủy</button>
        </footer>
    </section>
</div>
@endsection
