@extends('layouts.admin')
@section('title', $honor->exists ? 'Sửa Vinh danh' : 'Thêm Vinh danh')
@section('content')
<div class="honor-form-head">
    <div>
        <h1>{{ $honor->exists ? 'Sửa Vinh danh' : 'Thêm Vinh danh mới' }}</h1>
        <p>{{ $honor->exists ? 'Cập nhật thông tin vinh danh' : 'Khai báo thông tin cá nhân, tập thể hoặc dự án được vinh danh.' }}</p>
    </div>
    <a href="{{ route('admin.honors.index') }}" class="honor-back-btn"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
</div>

<form method="post" action="{{ $honor->exists ? route('admin.honors.update', $honor) : route('admin.honors.store') }}" class="admin-form honor-form">
    @csrf
    @if($honor->exists) @method('put') @endif

    <div class="honor-form-layout">

        {{-- Cột trái --}}
        <section class="honor-card">
            <h2><i class="fa-solid fa-circle-info"></i> Thông tin cơ bản</h2>
            <div class="honor-grid">
                <label class="honor-field @error('honor_type_id') has-error @enderror">
                    <span>Loại vinh danh <b>*</b></span>
                    <div class="honor-inline">
                        <select name="honor_type_id" id="honor-type-select" required>
                            <option value="">-- Chọn loại --</option>
                            @foreach($honorTypes as $type)
                            <option value="{{ $type->id }}" data-color="{{ $type->color }}" @selected(old('honor_type_id', $honor->honor_type_id) == $type->id)>
                                {{ $type->name }}
                            </option>
                            @endforeach
                        </select>
                        <button type="button" class="honor-add-type" onclick="openAddHonorTypeModal()" title="Thêm loại vinh danh">
                            <i class="fa-solid fa-plus"></i> Thêm loại
                        </button>
                    </div>
                    @error('honor_type_id')<small class="honor-error">{{ $message }}</small>@enderror
                </label>

                <label class="honor-field @error('year') has-error @enderror">
                    <span>Năm <b>*</b></span>
                    <select name="year" required>
                        <option value="">-- Chọn năm --</option>
                        @foreach($years as $y)
                        <option value="{{ $y }}" @selected(old('year', $honor->year) == $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                    @error('year')<small class="honor-error">{{ $message }}</small>@enderror
                </label>

                <label class="honor-field full @error('title') has-error @enderror">
                    <span>Tiêu đề <b>*</b></span>
                    <input type="text" name="title" value="{{ old('title', $honor->title) }}" maxlength="255" required placeholder="Nhập tiêu đề vinh danh">
                    @error('title')<small class="honor-error">{{ $message }}</small>@enderror
                </label>

                <label class="honor-field full @error('description') has-error @enderror">
                    <span>Mô tả</span>
                    <textarea name="description" rows="6" maxlength="500" placeholder="Mô tả ngắn (tối đa 500 ký tự)">{{ old('description', $honor->description) }}</textarea>
                    @error('description')<small class="honor-error">{{ $message }}</small>@enderror
                </label>

                <label class="honor-field full @error('link') has-error @enderror">
                    <span>Link chi tiết <em>(tùy chọn)</em></span>
                    <input type="url" name="link" value="{{ old('link', $honor->link) }}" placeholder="https://...">
                    @error('link')<small class="honor-error">{{ $message }}</small>@enderror
                </label>
            </div>
        </section>

        {{-- Cột phải --}}
        <aside class="honor-side">
            <section class="honor-card">
                <h2><i class="fa-regular fa-image"></i> Hình ảnh</h2>
                <input id="featured-image-id" type="hidden" name="image_id" value="{{ old('image_id', $honor->image_id) }}">
                <div id="featured-preview" class="featured-preview honor-preview {{ $honor->image ? 'has-image' : '' }}">
                    @if($honor->image)
                    <img src="{{ $honor->image->url }}" alt="{{ $honor->image->alt_text }}">
                    @else
                    <i class="fa-regular fa-image"></i>
                    <span>Chọn hình ảnh</span>
                    @endif
                </div>
                <div class="honor-image-actions">
                    <button type="button" class="media-modal-open">
                        {{ $honor->image ? 'Thay đổi hình ảnh' : 'Chọn hình ảnh' }}
                    </button>
                    <button type="button" id="remove-featured" class="honor-remove-image" {{ $honor->image ? '' : 'hidden' }}>
                        <i class="fa-solid fa-trash"></i> Xóa ảnh
                    </button>
                </div>
                @error('image_id')<small class="honor-error">{{ $message }}</small>@enderror
            </section>

            <section class="honor-card">
                <h2><i class="fa-solid fa-eye"></i> Hiển thị</h2>
                <label class="honor-field @error('sort_order') has-error @enderror">
                    <span>Thứ tự sắp xếp</span>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $honor->sort_order ?? 0) }}" min="0">
                    <small class="honor-hint">Số nhỏ hơn sẽ hiển thị trước</small>
                    @error('sort_order')<small class="honor-error">{{ $message }}</small>@enderror
                </label>

                <label class="honor-switch">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $honor->is_active ?? true))>
                    <span class="honor-switch-track"></span>
                    <span class="honor-switch-label">Kích hoạt hiển thị</span>
                </label>
            </section>

            <div class="honor-form-actions">
                <a href="{{ route('admin.honors.index') }}">Hủy</a>
                <button type="submit"><i class="fa-solid fa-check"></i> {{ $honor->exists ? 'Cập nhật' : 'Tạo mới' }}</button>
            </div>
        </aside>

    </div>
</form>

<div id="media-modal" class="media-modal" data-upload-url="{{ route('admin.media.upload') }}" aria-hidden="true">
    <div class="media-modal-backdrop" data-close-media></div>
    <section class="media-modal-dialog" role="dialog" aria-modal="true" aria-label="Chọn hình ảnh">
        <header>
            <div>
                <h2>Chọn hình ảnh</h2>
                <p>Tải ảnh mới hoặc chọn ảnh đã có trong thư viện.</p>
            </div>
            <button type="button" data-close-media aria-label="Đóng">×</button>
        </header>
        <div class="media-tabs">
            <button class="active" type="button" data-media-tab="library">Thư viện ảnh</button>
            <button type="button" data-media-tab="upload">Tải ảnh mới</button>
        </div>
        <div class="media-tab-pane active" data-media-pane="library">
            <div id="modal-media-grid" class="modal-media-grid">
                @foreach($media as $image)
                <button type="button" class="modal-media-item {{ old('image_id', $honor->image_id) == $image->id ? 'selected' : '' }}" 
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
            <input id="featured-upload" type="file" accept="image/*" style="display: none;">
            <div class="wp-upload-box" style="border: 2px dashed #ddd; border-radius: 8px; padding: 40px; text-align: center; cursor: pointer; background: #f9f9f9;" onclick="document.getElementById('featured-upload').click();">
                <i class="fa-solid fa-cloud-arrow-up" style="font-size: 48px; color: #999; display: block; margin-bottom: 16px;"></i>
                <p style="margin: 0; color: #666;">Kéo thả ảnh vào đây hoặc click để chọn file</p>
                <small style="color: #999; display: block; margin-top: 8px;">Hỗ trợ: JPG, PNG, GIF (tối đa 5MB)</small>
            </div>
            <div id="upload-progress" class="upload-progress" hidden style="margin-top: 16px; padding: 12px; background: #e7f4e9; border-radius: 4px; color: #236436;">
                <i class="fa-solid fa-spinner fa-spin"></i> Đang tải ảnh lên...
            </div>
        </div>
        <footer>
            <p id="selected-media-name" style="flex: 1; font-size: 13px; color: #666;">Chưa chọn ảnh</p>
            <button type="button" class="btn" id="confirm-featured" disabled>Chọn ảnh này</button>
            <button type="button" class="btn secondary" data-close-media>Hủy</button>
        </footer>
    </section>
</div>

<!-- Modal thêm loại vinh danh -->
<div id="add-honor-type-modal" class="media-modal" aria-hidden="true" style="display: none;">
    <div class="media-modal-backdrop" onclick="closeAddHonorTypeModal()"></div>
    <section class="media-modal-dialog" role="dialog" aria-modal="true" style="max-width: 500px;">
        <header>
            <div>
                <h2>Thêm loại vinh danh mới</h2>
                <p>Tạo loại vinh danh để phân loại các cá nhân, tập thể, dự án</p>
            </div>
            <button type="button" onclick="closeAddHonorTypeModal()" aria-label="Đóng">×</button>
        </header>
        <form id="add-honor-type-form" style="padding: 24px;">
            @csrf
            <label style="display: block; margin-bottom: 20px;">
                <span style="display: block; margin-bottom: 8px; font-weight: 600;">Tên loại <span style="color: red;">*</span></span>
                <input type="text" name="name" id="new-honor-type-name" required 
                    style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;" 
                    placeholder="Ví dụ: Cá nhân, Tập thể, Dự án...">
            </label>
            <label style="display: block; margin-bottom: 20px;">
                <span style="display: block; margin-bottom: 8px; font-weight: 600;">Màu sắc</span>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <input type="color" name="color" id="new-honor-type-color" value="#2366d8" 
                        style="width: 60px; height: 40px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;">
                    <small style="color: #666;">Màu để phân biệt loại vinh danh</small>
                </div>
            </label>
            <div id="add-honor-type-error" style="display: none; padding: 12px; background: #fff0ed; color: #a03520; border-radius: 4px; margin-bottom: 16px;"></div>
        </form>
        <footer style="display: flex; justify-content: flex-end; gap: 12px; padding: 16px 24px; border-top: 1px solid #eee;">
            <button type="button" class="btn secondary" onclick="closeAddHonorTypeModal()">Hủy</button>
            <button type="button" class="btn" onclick="submitAddHonorType()">
                <i class="fa-solid fa-check"></i> Thêm loại
            </button>
        </footer>
    </section>
</div>

<script>
function openAddHonorTypeModal() {
    const modal = document.getElementById('add-honor-type-modal');
    modal.style.display = 'block';
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('modal-open');
    document.getElementById('new-honor-type-name').focus();
}

function closeAddHonorTypeModal() {
    const modal = document.getElementById('add-honor-type-modal');
    modal.style.display = 'none';
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('modal-open');
    document.getElementById('add-honor-type-form').reset();
    document.getElementById('add-honor-type-error').style.display = 'none';
}

async function submitAddHonorType() {
    const nameInput = document.getElementById('new-honor-type-name');
    const colorInput = document.getElementById('new-honor-type-color');
    const errorDiv = document.getElementById('add-honor-type-error');
    
    const name = nameInput.value.trim();
    if (!name) {
        errorDiv.textContent = 'Vui lòng nhập tên loại vinh danh';
        errorDiv.style.display = 'block';
        nameInput.focus();
        return;
    }

    errorDiv.style.display = 'none';

    try {
        const response = await fetch('{{ route('admin.honor-types.store') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                name: name,
                color: colorInput.value,
            }),
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.message || 'Có lỗi xảy ra');
        }

        // Thêm option mới vào select
        const select = document.getElementById('honor-type-select');
        const option = new Option(data.honorType.name, data.honorType.id, true, true);
        option.dataset.color = data.honorType.color;
        select.add(option);
        
        closeAddHonorTypeModal();
        
        // Show success message
        const successDiv = document.createElement('div');
        successDiv.className = 'admin-flash success';
        successDiv.innerHTML = `<i class="fa-solid fa-circle-check"></i><span>Đã thêm loại "${data.honorType.name}" thành công!</span>`;
        document.querySelector('.admin-content').prepend(successDiv);
        setTimeout(() => successDiv.remove(), 3000);
        
    } catch (error) {
        errorDiv.textContent = error.message;
        errorDiv.style.display = 'block';
    }
}

// Enter to submit
document.getElementById('new-honor-type-name')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        submitAddHonorType();
    }
});
</script>
@endsection
