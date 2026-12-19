@extends('layouts.admin')
@section('title', $category->exists ? 'Sửa danh mục' : 'Thêm danh mục')
@section('content')
@php
    $parentId = old('parent_id', $category->parent_id);
    $active = (bool) old('is_active', $category->exists ? $category->is_active : true);
@endphp
@include('admin.news.form-styles')

<div class="nf-head">
    <div>
        <a class="nf-back" href="{{ route('admin.news-categories.index') }}"><i class="fa-solid fa-arrow-left"></i> Danh mục tin tức</a>
        <h1>{{ $category->exists ? 'Sửa danh mục' : 'Thêm danh mục mới' }}</h1>
        <p>Danh mục đa cấp giúp phân loại bài viết và tạo trang lọc tin tức theo chủ đề.</p>
    </div>
    @if($category->exists && $category->is_active)
        <a class="nf-btn ghost" href="{{ route('news.index', ['category' => $category->slug]) }}" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> Xem trang danh mục</a>
    @endif
</div>

@if($errors->any())
    <div class="nf-alert"><i class="fa-solid fa-circle-exclamation"></i> Vui lòng kiểm tra lại các trường được đánh dấu.</div>
@endif

<form method="post" action="{{ $category->exists ? route('admin.news-categories.update', $category) : route('admin.news-categories.store') }}" class="nf-layout" data-slug-form>
    @csrf
    @if($category->exists) @method('put') @endif

    <div class="nf-main">
        <section class="nf-card">
            <header><span><i class="fa-solid fa-folder-open"></i></span><div><h2>Thông tin danh mục</h2><p>Tên hiển thị trên website và trong trình soạn bài viết.</p></div></header>

            <label class="nf-field @error('name') invalid @enderror">
                <span>Tên danh mục <b>*</b></span>
                <input type="text" name="name" value="{{ old('name', $category->name) }}" maxlength="255" required placeholder="Ví dụ: Tin hoạt động" data-slug-source autofocus>
                @error('name')<em>{{ $message }}</em>@enderror
            </label>

            <label class="nf-field @error('slug') invalid @enderror">
                <span>Đường dẫn (slug)</span>
                <div class="nf-slug">
                    <small>/tin-tuc-su-kien?category=</small>
                    <input type="text" name="slug" value="{{ old('slug', $category->slug) }}" maxlength="255" placeholder="tu-dong-tao-theo-ten" data-slug-target @if($category->exists) data-slug-locked @endif>
                    <button type="button" data-slug-regen title="Tạo lại từ tên"><i class="fa-solid fa-rotate"></i></button>
                </div>
                <small>Để trống sẽ tự tạo theo tên. Đổi slug của danh mục đang dùng sẽ làm thay đổi đường dẫn trang lọc.</small>
                @error('slug')<em>{{ $message }}</em>@enderror
            </label>

            <label class="nf-field @error('parent_id') invalid @enderror">
                <span>Danh mục cha</span>
                <select name="parent_id">
                    <option value="">— Không có (danh mục gốc) —</option>
                    @foreach($tree as $item)
                        <option value="{{ $item->id }}" @selected((string) $parentId === (string) $item->id)>{{ $item->depth_prefix }}{{ $item->name }}@unless($item->is_active) (đang ẩn)@endunless</option>
                    @endforeach
                </select>
                <small>Bài viết thuộc danh mục con cũng hiện khi lọc theo danh mục cha.</small>
                @error('parent_id')<em>{{ $message }}</em>@enderror
            </label>
        </section>
    </div>

    <aside class="nf-side">
        <section class="nf-card">
            <header><span><i class="fa-solid fa-eye"></i></span><div><h2>Hiển thị</h2></div></header>
            <label class="nf-switch">
                <input type="checkbox" name="is_active" value="1" @checked($active)>
                <i></i>
                <span><b>Kích hoạt</b><small>Tắt để ẩn danh mục khỏi website và trình soạn bài.</small></span>
            </label>
            <label class="nf-field @error('sort_order') invalid @enderror">
                <span>Thứ tự sắp xếp</span>
                <input type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" min="0">
                <small>Số nhỏ hiển thị trước.</small>
                @error('sort_order')<em>{{ $message }}</em>@enderror
            </label>
        </section>

        @if($category->exists)
            <section class="nf-card nf-stats">
                <div><b>{{ $postCount }}</b><span>bài viết</span></div>
                <div><b>{{ $category->children()->count() }}</b><span>danh mục con</span></div>
            </section>
        @endif

        <div class="nf-actions">
            <button type="submit" class="nf-btn primary"><i class="fa-solid fa-check"></i> {{ $category->exists ? 'Lưu thay đổi' : 'Tạo danh mục' }}</button>
            <a href="{{ route('admin.news-categories.index') }}" class="nf-btn ghost">Hủy</a>
        </div>
    </aside>
</form>
@include('admin.news.slug-script')
@endsection
