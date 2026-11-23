@extends('layouts.admin')
@section('title', $category->exists ? 'Sửa danh mục hình ảnh' : 'Thêm danh mục hình ảnh')
@section('content')

<div class="admin-title">
    <div>
        <h1>{{ $category->exists ? 'Sửa danh mục hình ảnh' : 'Thêm danh mục hình ảnh' }}</h1>
        <p>{{ $category->exists ? 'Cập nhật thông tin danh mục' : 'Tạo danh mục hình ảnh mới' }}</p>
    </div>
    <a href="{{ route('admin.gallery-categories.index') }}" class="btn secondary">
        <i class="fa-solid fa-arrow-left"></i> Quay lại
    </a>
</div>

<form method="post"
    action="{{ $category->exists ? route('admin.gallery-categories.update', $category) : route('admin.gallery-categories.store') }}"
    class="admin-form">
    @csrf
    @if($category->exists) @method('put') @endif

    <div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start;">

        {{-- Cột trái --}}
        <section class="panel">
            <h2>Thông tin danh mục</h2>
            <div class="form-grid">
                <label class="field span-2 @error('title') error @enderror">
                    Tiêu đề <span class="required">*</span>
                    <input type="text" name="title" value="{{ old('title', $category->title) }}"
                        maxlength="255" required placeholder="Nhập tiêu đề danh mục...">
                    @error('title')<span class="error-msg">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>

        {{-- Cột phải --}}
        <div>
            <section class="panel">
                <h2>Hình ảnh đại diện</h2>
                <input id="featured-image-id" type="hidden" name="image_id"
                    value="{{ old('image_id', $category->image_id) }}">
                <div id="featured-preview"
                    class="featured-preview {{ $category->image ? 'has-image' : '' }}"
                    style="height:180px;max-width:100%;margin-bottom:12px;">
                    @if($category->image)
                        <img src="{{ $category->image->url }}" alt="{{ $category->title }}">
                    @else
                        <i class="fa-regular fa-image"></i>
                        <span>Chọn hình ảnh</span>
                    @endif
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="media-modal-open">
                        {{ $category->image ? 'Thay đổi ảnh' : 'Chọn ảnh' }}
                    </button>
                    <button type="button" id="remove-featured" {{ $category->image ? '' : 'hidden' }}
                        style="background:#dc3545;color:white;border:0;padding:10px 16px;border-radius:4px;cursor:pointer;font-size:12px;">
                        <i class="fa-solid fa-trash"></i> Xóa ảnh
                    </button>
                </div>
                @error('image_id')<span class="error-msg" style="display:block;margin-top:8px;">{{ $message }}</span>@enderror
            </section>

            <section class="panel">
                <h2>Hiển thị</h2>
                <label class="field @error('sort_order') error @enderror" style="margin-bottom:16px;">
                    Thứ tự sắp xếp
                    <input type="number" name="sort_order"
                        value="{{ old('sort_order', $category->sort_order ?? 0) }}"
                        min="0" style="width:100%;">
                    <small style="display:block;margin-top:4px;color:#666;font-size:11px;">Số nhỏ hơn hiển thị trước</small>
                    @error('sort_order')<span class="error-msg">{{ $message }}</span>@enderror
                </label>
                <label class="field checkbox-field"
                    style="display:flex;align-items:center;gap:12px;padding:12px;background:#f8f9fa;border-radius:6px;cursor:pointer;">
                    <input type="checkbox" name="is_active" value="1"
                        @checked(old('is_active', $category->is_active ?? true))
                        style="width:20px;height:20px;cursor:pointer;">
                    <span style="font-weight:600;font-size:14px;">Kích hoạt hiển thị</span>
                </label>
            </section>

            <div class="form-actions" style="padding:0;">
                <button type="submit" class="btn">
                    <i class="fa-solid fa-check"></i> {{ $category->exists ? 'Cập nhật' : 'Tạo mới' }}
                </button>
                <a href="{{ route('admin.gallery-categories.index') }}" class="btn secondary">Hủy</a>
            </div>
        </div>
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
