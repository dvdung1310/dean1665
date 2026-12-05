@extends('layouts.admin')
@section('title', $category->exists ? 'Sửa danh mục' : 'Thêm danh mục')
@section('content')

<div class="admin-title">
    <div>
        <h1>{{ $category->exists ? 'Sửa danh mục' : 'Thêm danh mục mới' }}</h1>
        <p>Danh mục đa cấp giúp phân loại bài viết theo chủ đề.</p>
    </div>
    <a href="{{ route('admin.news-categories.index') }}" class="btn secondary">
        <i class="fa-solid fa-arrow-left"></i> Quay lại
    </a>
</div>

<form method="post"
    action="{{ $category->exists ? route('admin.news-categories.update', $category) : route('admin.news-categories.store') }}"
    class="admin-form">
    @csrf
    @if($category->exists) @method('put') @endif

    <div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start;">

        {{-- Cột trái --}}
        <section class="panel">
            <h2>Thông tin danh mục</h2>
            <div class="form-grid">
                <label class="field span-2 @error('name') error @enderror">
                    Tên danh mục <span class="required">*</span>
                    <input type="text" name="name" value="{{ old('name', $category->name) }}"
                        maxlength="255" required placeholder="Nhập tên danh mục...">
                    @error('name')<span class="error-msg">{{ $message }}</span>@enderror
                </label>

                <label class="field span-2 @error('slug') error @enderror">
                    Slug (đường dẫn)
                    <input type="text" name="slug" value="{{ old('slug', $category->slug) }}"
                        maxlength="255" placeholder="tu-dong-tao-theo-ten">
                    <small style="display:block;margin-top:4px;color:#888;font-size:11px;">Để trống sẽ tự động tạo theo tên.</small>
                    @error('slug')<span class="error-msg">{{ $message }}</span>@enderror
                </label>

                <label class="field span-2 @error('parent_id') error @enderror">
                    Danh mục cha
                    <select name="parent_id">
                        <option value="">— Không có (danh mục gốc) —</option>
                        @foreach($tree as $item)
                        <option value="{{ $item->id }}"
                            @selected(old('parent_id', $category->parent_id) == $item->id)>
                            {{ $item->depth_prefix }}{{ $item->name }}
                        </option>
                        @endforeach
                    </select>
                    @error('parent_id')<span class="error-msg">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>

        {{-- Cột phải --}}
        <div>
            <section class="panel">
                <h2>Hiển thị</h2>
                <label class="field @error('sort_order') error @enderror" style="margin-bottom:16px;">
                    Thứ tự sắp xếp
                    <input type="number" name="sort_order"
                        value="{{ old('sort_order', $category->sort_order ?? 0) }}"
                        min="0" style="width:100%;">
                    <small style="display:block;margin-top:4px;color:#888;font-size:11px;">Số nhỏ hơn hiển thị trước.</small>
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
                <a href="{{ route('admin.news-categories.index') }}" class="btn secondary">Hủy</a>
            </div>
        </div>
    </div>
</form>
@endsection
