@extends('layouts.admin')
@section('title','Tin tức & Sự kiện')
@section('content')

{{-- Stats --}}
<div class="user-stats">
    <article>
        <span class="user-stat-icon blue"><i class="fa-regular fa-newspaper"></i></span>
        <div>
            <strong>{{ $posts->total() }}</strong>
            <b>Tổng bài viết</b>
            <small>Tất cả bài viết trong hệ thống</small>
        </div>
    </article>
    <article>
        <span class="user-stat-icon green"><i class="fa-solid fa-circle-check"></i></span>
        <div>
            <strong>{{ $published }}</strong>
            <b>Đã đăng</b>
            <small>Đang hiển thị trên website</small>
        </div>
    </article>
    <article>
        <span class="user-stat-icon amber"><i class="fa-regular fa-clock"></i></span>
        <div>
            <strong>{{ $drafts }}</strong>
            <b>Bản nháp</b>
            <small>Chưa được xuất bản</small>
        </div>
    </article>
</div>

{{-- Filter card --}}
<section class="user-filter-card">
    <div class="user-filter-head">
        <div>
            <h1>Danh sách tin tức</h1>
            <p>Quản lý bài viết và sự kiện hiển thị trên website.</p>
        </div>
        @if(auth()->user()->hasPermission('news.create'))
        <a class="user-add-btn" href="{{ route('admin.posts.create') }}">
            <i class="fa-solid fa-plus"></i> Viết bài mới
        </a>
        @endif
    </div>
    <form class="user-filters" method="get" action="{{ route('admin.posts.index') }}">
        <label class="user-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input name="q" value="{{ request('q') }}" placeholder="Tìm theo tiêu đề bài viết...">
        </label>
        <label class="user-select">
            <i class="fa-solid fa-filter"></i>
            <select name="status">
                <option value="">Tất cả trạng thái</option>
                <option value="published" @selected(request('status')==='published')>Đang hiển thị</option>
                <option value="scheduled" @selected(request('status')==='scheduled')>Hẹn giờ đăng</option>
                <option value="expired" @selected(request('status')==='expired')>Đã hết hạn</option>
                <option value="draft" @selected(request('status')==='draft')>Bản nháp</option>
            </select>
            <i class="fa-solid fa-chevron-down"></i>
        </label>
        <label class="user-select">
            <i class="fa-solid fa-folder-tree"></i>
            <select name="category">
                <option value="">Tất cả danh mục</option>
                @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected((string) request('category') === (string) $cat->id)>{{ $cat->depth_prefix }}{{ $cat->name }}</option>
                @endforeach
            </select>
            <i class="fa-solid fa-chevron-down"></i>
        </label>
        <label class="user-select">
            <i class="fa-solid fa-list-ol"></i>
            <select name="per_page">
                @foreach([10,15,25,50] as $size)
                <option value="{{ $size }}" @selected((int)request('per_page',15)===$size)>{{ $size }} bài/trang</option>
                @endforeach
            </select>
            <i class="fa-solid fa-chevron-down"></i>
        </label>
        <button class="user-filter-submit" type="submit">
            <i class="fa-solid fa-sliders"></i> Lọc
        </button>
        @if(request()->hasAny(['q','status','category','per_page']))
        <a class="user-filter-reset" href="{{ route('admin.posts.index') }}">
            <i class="fa-solid fa-rotate-left"></i> Đặt lại
        </a>
        @endif
    </form>
</section>

{{-- Table card --}}
<section class="user-table-card">
    <div class="user-result-bar">
        <span>Hiển thị <b>{{ $posts->firstItem() ?? 0 }}–{{ $posts->lastItem() ?? 0 }}</b> trong <b>{{ $posts->total() }}</b> bài viết</span>
        @if(request()->hasAny(['q','status','category']))<small>Kết quả đã được lọc</small>@endif
    </div>
    <div class="table-wrap">
        <table class="user-table">
            <thead>
                <tr>
                    <th class="user-index">STT</th>
                    <th>Bài viết</th>
                    <th>Danh mục</th>
                    <th>Tác giả</th>
                    <th>Ngày đăng</th>
                    <th>Trạng thái</th>
                    <th class="user-actions-head">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($posts as $post)
                <tr>
                    <td class="user-index">{{ ($posts->firstItem() ?? 1) + $loop->index }}</td>
                    <td>
                        <div class="user-identity">
                            @if($post->featuredImage)
                            <img src="{{ $post->featuredImage->url }}" alt=""
                                style="width:48px;height:48px;object-fit:cover;border-radius:6px;flex-shrink:0;">
                            @else
                            <div style="width:48px;height:48px;background:#f1f4f8;border-radius:6px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="fa-regular fa-image" style="color:#aaa;font-size:18px;"></i>
                            </div>
                            @endif
                            <div>
                                <b>{{ $post->title }}</b>
                                <small>/{{ $post->slug }}</small>
                            </div>
                        </div>
                    </td>
                    <td>{{ $post->newsCategory?->name ?: '—' }}</td>
                    <td>{{ $post->author?->name ?: '—' }}</td>
                    <td>
                        @if($post->published_at)
                        <span class="user-date">
                            {{ $post->published_at->format('d/m/Y') }}
                            <small>{{ $post->published_at->format('H:i') }}</small>
                        </span>
                        @else
                        <span style="color:#aaa;">—</span>
                        @endif
                    </td>
                    <td>
                        @if($post->status !== 'published')
                        <span class="user-status pending"><i></i> Bản nháp</span>
                        @elseif($post->published_at?->isFuture())
                        <span class="user-status" style="background:#eff8ff;color:#175cd3"><i style="background:#175cd3"></i> Hẹn giờ</span>
                        @elseif($post->expires_at?->isPast())
                        <span class="user-status" style="background:#fef3f2;color:#b42318"><i style="background:#b42318"></i> Hết hạn</span>
                        @else
                        <span class="user-status active"><i></i> Đang hiển thị</span>
                        @endif
                    </td>
                    <td>
                        <div class="user-actions">
                            @if($post->isVisible())
                            <a href="{{ route('news.show', $post->slug) }}" target="_blank" title="Xem bài viết">
                                <i class="fa-regular fa-eye"></i>
                            </a>
                            @endif
                            @if(auth()->user()->hasPermission('news.edit'))
                            <a href="{{ route('admin.posts.edit', $post) }}" title="Sửa">
                                <i class="fa-regular fa-pen-to-square"></i>
                            </a>
                            <form method="post" action="{{ route('admin.posts.destroy', $post) }}"
                                onsubmit="return confirm('Xóa bài viết {{ addslashes($post->title) }}?')">
                                @csrf @method('delete')
                                <button title="Xóa"><i class="fa-regular fa-trash-can"></i></button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7">
                        <div class="user-empty">
                            <i class="fa-regular fa-newspaper"></i>
                            <b>Không tìm thấy bài viết</b>
                            <span>Hãy thay đổi điều kiện lọc hoặc viết bài mới.</span>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($posts->hasPages())
    <div class="user-pagination">{{ $posts->links() }}</div>
    @endif
</section>
@endsection
