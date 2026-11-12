@extends('layouts.admin')
@section('title', 'Banner')
@section('content')
<section class="panel banner-one-screen">
    <div class="banner-manager-summary"><span><b>{{ $banners->count() }}</b> ảnh banner hiện có</span><small>Ảnh mới tải lên sẽ xuất hiện ngay trong danh sách phía dưới.</small></div>
    <form class="banner-quick-add" method="post" enctype="multipart/form-data" action="{{ route('admin.banners.store') }}">@csrf
        <label><input id="banner-quick-input" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-max-bytes="52428800" required><span><i class="fa-solid fa-plus"></i><b>Chọn ảnh</b></span></label>
        <div id="banner-quick-preview" class="banner-quick-preview"><i class="fa-regular fa-image"></i><span>Chưa chọn ảnh</span></div>
        <button class="btn" type="submit" data-upload-submit><i class="fa-solid fa-upload"></i> <span>Tải ảnh lên</span></button><small class="banner-upload-limit">Tối đa 50MB</small>
    </form>
</section>

<section class="panel"><div class="simple-banner-grid">
    @forelse($banners as $banner)
        <article>
            <img src="{{ $banner->image->url }}" alt="Ảnh banner">
            <div class="banner-inline-actions">
                <form class="banner-inline-replace" method="post" enctype="multipart/form-data" action="{{ route('admin.banners.update',$banner) }}">@csrf @method('put')
                    <label><input type="file" name="image" accept="image/jpeg,image/png,image/webp" required><span><i class="fa-regular fa-image"></i> Chọn ảnh thay thế</span></label>
                    <button type="submit"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
                </form>
                <form method="post" action="{{ route('admin.banners.destroy',$banner) }}" onsubmit="return confirm('Xóa ảnh banner này?')">@csrf @method('delete')<button class="banner-delete"><i class="fa-regular fa-trash-can"></i> Xóa</button></form>
            </div>
        </article>
    @empty
        <div class="empty">Chưa có ảnh banner.</div>
    @endforelse
</div></section>
@endsection
