@extends('layouts.admin')
@section('title', $item->exists ? 'Sửa ảnh' : 'Thêm ảnh')
@section('content')

<div class="admin-title">
    <div>
        <h1>{{ $item->exists ? 'Sửa ảnh' : 'Thêm ảnh mới' }}</h1>
        <p>{{ $galleryCategory->title }}</p>
    </div>
    <a href="{{ route('admin.gallery-categories.items.index', $galleryCategory) }}" class="btn secondary">
        <i class="fa-solid fa-arrow-left"></i> Quay lại
    </a>
</div>

<form method="post"
    action="{{ $item->exists ? route('admin.gallery-categories.items.update', [$galleryCategory, $item]) : route('admin.gallery-categories.items.store', $galleryCategory) }}"
    class="admin-form"
    onsubmit="this.querySelector('[type=submit]').disabled=true;">
    @csrf
    @if($item->exists) @method('put') @endif

    <div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start;">

        {{-- Cột trái --}}
        <div>
            <section class="panel">
                <h2>Thông tin ảnh</h2>
                <div class="form-grid">
                    <label class="field span-2 @error('title') error @enderror">
                        Tiêu đề <span class="required">*</span>
                        <input type="text" name="title" value="{{ old('title', $item->title) }}"
                            maxlength="255" required placeholder="Nhập tiêu đề ảnh...">
                        @error('title')<span class="error-msg">{{ $message }}</span>@enderror
                    </label>
                </div>
            </section>

            {{-- Phần nhiều ảnh — chỉ hiện khi đang edit --}}
            @if($item->exists)
            <section class="panel">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                    <h2 style="margin:0;">Thư viện ảnh <small style="font-size:13px;color:#888;font-weight:400;">({{ $item->photos->count() }} ảnh)</small></h2>
                    <button type="button" class="btn" id="open-photos-modal" style="font-size:13px;padding:8px 16px;">
                        <i class="fa-solid fa-plus"></i> Thêm ảnh
                    </button>
                </div>

                @if($item->photos->isNotEmpty())
                <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;">
                    @foreach($item->photos as $photo)
                    <div style="position:relative;border-radius:8px;overflow:hidden;aspect-ratio:1;background:#f1f4f8;">
                        @if($photo->media)
                            <img src="{{ $photo->media->url }}" alt=""
                                style="width:100%;height:100%;object-fit:cover;display:block;">
                        @endif
                        <button type="button"
                            onclick="deletePhoto('{{ route('admin.gallery-categories.items.photos.destroy', [$galleryCategory, $item, $photo]) }}')"
                            style="position:absolute;top:4px;right:4px;width:26px;height:26px;border-radius:50%;background:rgba(220,53,69,0.9);color:white;border:0;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:11px;">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                    @endforeach
                </div>
                @else
                <div style="padding:32px;text-align:center;background:#f8f9fa;border-radius:8px;color:#888;">
                    <i class="fa-regular fa-images" style="font-size:32px;display:block;margin-bottom:8px;"></i>
                    Chưa có ảnh nào. Nhấn "Thêm ảnh" để thêm.
                </div>
                @endif
            </section>
            @endif
        </div>

        {{-- Cột phải --}}
        <div>
            <section class="panel">
                <h2>Ảnh đại diện</h2>
                <input id="featured-image-id" type="hidden" name="image_id"
                    value="{{ old('image_id', $item->image_id) }}">
                <div id="featured-preview"
                    class="featured-preview {{ $item->image ? 'has-image' : '' }}"
                    style="height:180px;max-width:100%;margin-bottom:12px;">
                    @if($item->image)
                        <img src="{{ $item->image->url }}" alt="{{ $item->title }}">
                    @else
                        <i class="fa-regular fa-image"></i>
                        <span>Chọn hình ảnh</span>
                    @endif
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="media-modal-open">
                        {{ $item->image ? 'Thay đổi ảnh' : 'Chọn ảnh' }}
                    </button>
                    <button type="button" id="remove-featured" {{ $item->image ? '' : 'hidden' }}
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
                        value="{{ old('sort_order', $item->sort_order ?? 0) }}"
                        min="0" style="width:100%;">
                    <small style="display:block;margin-top:4px;color:#666;font-size:11px;">Số nhỏ hơn hiển thị trước</small>
                    @error('sort_order')<span class="error-msg">{{ $message }}</span>@enderror
                </label>
                <label class="field checkbox-field"
                    style="display:flex;align-items:center;gap:12px;padding:12px;background:#f8f9fa;border-radius:6px;cursor:pointer;">
                    <input type="checkbox" name="is_active" value="1"
                        @checked(old('is_active', $item->is_active ?? true))
                        style="width:20px;height:20px;cursor:pointer;">
                    <span style="font-weight:600;font-size:14px;">Kích hoạt hiển thị</span>
                </label>
            </section>

            <div class="form-actions" style="padding:0;">
                <button type="submit" class="btn">
                    <i class="fa-solid fa-check"></i> {{ $item->exists ? 'Cập nhật' : 'Tạo mới' }}
                </button>
                <a href="{{ route('admin.gallery-categories.items.index', $galleryCategory) }}" class="btn secondary">Hủy</a>
            </div>
        </div>
    </div>
</form>

{{-- Modal chọn ảnh đại diện --}}
<div id="media-modal" class="media-modal" data-upload-url="{{ route('admin.media.upload') }}" aria-hidden="true">
    <div class="media-modal-backdrop" data-close-media></div>
    <section class="media-modal-dialog" role="dialog" aria-modal="true" aria-label="Chọn hình ảnh">
        <header>
            <div><h2>Chọn ảnh đại diện</h2><p>Tải ảnh mới hoặc chọn ảnh đã có trong thư viện.</p></div>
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
                    class="modal-media-item {{ old('image_id', $item->image_id) == $image->id ? 'selected' : '' }}"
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

{{-- Form xóa photo — đặt ngoài form chính để tránh lồng form --}}
@if($item->exists)
<form id="delete-photo-form" method="post" action="" style="display:none;">
    @csrf
    @method('delete')
</form>
@endif

<script>
function deletePhoto(url) {
    if (!confirm('Xóa ảnh này?')) return;
    const form = document.getElementById('delete-photo-form');
    form.action = url;
    form.submit();
}
</script>

{{-- Modal thêm nhiều ảnh vào thư viện --}}
@if($item->exists)
<div id="photos-modal" class="media-modal" aria-hidden="true" style="display:none;">
    <div class="media-modal-backdrop" onclick="closePhotosModal()"></div>
    <section class="media-modal-dialog" role="dialog" aria-modal="true" aria-label="Thêm ảnh vào thư viện"
        style="display:flex;flex-direction:column;max-height:90vh;">
        <header style="flex-shrink:0;">
            <div><h2>Thêm ảnh vào thư viện</h2><p>Chọn nhiều ảnh cùng lúc từ thư viện.</p></div>
            <button type="button" onclick="closePhotosModal()" aria-label="Đóng">×</button>
        </header>
        <div style="flex:1;overflow-y:auto;padding:16px 24px;">
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;" id="photos-grid">
                @foreach($media as $image)
                <button type="button"
                    data-photos-media-id="{{ $image->id }}"
                    onclick="togglePhotoSelect(this)"
                    style="position:relative;padding:0;border:2px solid transparent;border-radius:8px;overflow:hidden;aspect-ratio:1;cursor:pointer;background:#f1f4f8;">
                    <img src="{{ $image->url }}" alt="{{ $image->alt_text }}" style="width:100%;height:100%;object-fit:cover;display:block;">
                    <div class="photo-check" style="display:none;position:absolute;top:4px;right:4px;width:22px;height:22px;border-radius:50%;background:#2366d8;color:white;font-size:12px;align-items:center;justify-content:center;">
                        <i class="fa-solid fa-check"></i>
                    </div>
                </button>
                @endforeach
            </div>
        </div>
        <footer style="flex-shrink:0;display:flex;justify-content:space-between;align-items:center;padding:16px 24px;border-top:1px solid #eee;background:#fff;">
            <span id="photos-selected-count" style="font-size:13px;color:#666;">Chưa chọn ảnh nào</span>
            <div style="display:flex;gap:10px;">
                <button type="button" class="btn secondary" onclick="closePhotosModal()">Hủy</button>
                <button type="button" class="btn" id="confirm-photos" onclick="submitPhotos()" disabled>
                    <i class="fa-solid fa-check"></i> Thêm ảnh đã chọn
                </button>
            </div>
        </footer>
    </section>
</div>

<form id="photos-submit-form" method="post"
    action="{{ route('admin.gallery-categories.items.photos.store', [$galleryCategory, $item]) }}"
    style="display:none;">
    @csrf
    <div id="photos-hidden-inputs"></div>
</form>

<script>
function openPhotosModal() {
    const modal = document.getElementById('photos-modal');
    modal.style.display = 'block';
    modal.setAttribute('aria-hidden', 'false');
    // Reset selections
    document.querySelectorAll('[data-photos-media-id]').forEach(btn => {
        btn.style.borderColor = 'transparent';
        btn.querySelector('.photo-check').style.display = 'none';
    });
    updatePhotosCount();
}

function closePhotosModal() {
    const modal = document.getElementById('photos-modal');
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
}

function togglePhotoSelect(btn) {
    const isSelected = btn.style.borderColor === 'rgb(35, 102, 216)';
    btn.style.borderColor = isSelected ? 'transparent' : '#2366d8';
    const check = btn.querySelector('.photo-check');
    check.style.display = isSelected ? 'none' : 'flex';
    updatePhotosCount();
}

function updatePhotosCount() {
    const selected = document.querySelectorAll('[data-photos-media-id][style*="rgb(35, 102, 216)"]');
    const count = selected.length;
    document.getElementById('photos-selected-count').textContent =
        count > 0 ? `Đã chọn ${count} ảnh` : 'Chưa chọn ảnh nào';
    document.getElementById('confirm-photos').disabled = count === 0;
}

function submitPhotos() {
    const selected = document.querySelectorAll('[data-photos-media-id][style*="rgb(35, 102, 216)"]');
    const container = document.getElementById('photos-hidden-inputs');
    container.innerHTML = '';
    selected.forEach(btn => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'media_ids[]';
        input.value = btn.dataset.photosMediaId;
        container.appendChild(input);
    });
    document.getElementById('photos-submit-form').submit();
}

document.getElementById('open-photos-modal')?.addEventListener('click', openPhotosModal);
</script>
@endif
@endsection
