@extends('layouts.admin')
@section('title', $post->exists ? 'Sửa bài viết' : 'Viết bài mới')
@section('content')
@php
    $publishedAt = old('published_at', $post->published_at?->format('Y-m-d\TH:i'));
    $expiresAt = old('expires_at', $post->expires_at?->format('Y-m-d\TH:i'));
    $state = match (true) {
        !$post->exists || $post->status !== 'published' => 'draft',
        $post->expires_at && $post->expires_at->isPast() => 'expired',
        $post->published_at && $post->published_at->isFuture() => 'scheduled',
        default => 'published',
    };
    $stateInfo = [
        'draft' => ['fa-regular fa-file-lines', $post->exists ? 'Bản nháp' : 'Bài viết mới', 'Chưa hiển thị trên website.'],
        'scheduled' => ['fa-regular fa-clock', 'Đã hẹn giờ đăng', 'Tự hiển thị lúc '.$post->published_at?->format('H:i d/m/Y').'.'],
        'published' => ['fa-solid fa-circle-check', 'Đang hiển thị', 'Đăng lúc '.$post->published_at?->format('H:i d/m/Y').'.'],
        'expired' => ['fa-solid fa-hourglass-end', 'Đã hết hạn', 'Ẩn khỏi website từ '.$post->expires_at?->format('H:i d/m/Y').'.'],
    ][$state];
    $categoryId = old('news_category_id', $post->news_category_id);
    $group = old('post_group', $post->post_group) ?? '';
    $images = $media->filter(fn ($item) => str_starts_with((string) $item->mime_type, 'image/'));
@endphp
@include('admin.news.form-styles')

<div class="nf-head">
    <div>
        <a class="nf-back" href="{{ route('admin.posts.index') }}"><i class="fa-solid fa-arrow-left"></i> Danh sách bài viết</a>
        <h1>{{ $post->exists ? 'Sửa bài viết' : 'Viết bài mới' }}</h1>
        <p>Soạn nội dung, chọn danh mục và ảnh đại diện; lưu nháp hoặc đăng ngay, có thể hẹn giờ đăng.</p>
    </div>
    @if($state === 'published')
        <a class="nf-btn ghost" href="{{ route('news.show', $post->slug) }}" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> Xem trên website</a>
    @endif
</div>

@if($errors->any())
    <div class="nf-alert"><i class="fa-solid fa-circle-exclamation"></i> {{ $errors->first() }}</div>
@endif

<form method="post" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" class="nf-layout" data-slug-form data-post-form>
    @csrf
    @if($post->exists) @method('put') @endif

    <div class="nf-main">
        <section class="nf-card">
            <label class="nf-field nf-title @error('title') invalid @enderror">
                <span>Tiêu đề <b>*</b> <small class="nf-count" data-count-for="title"></small></span>
                <input type="text" name="title" value="{{ old('title', $post->title) }}" maxlength="220" required placeholder="Nhập tiêu đề bài viết" data-slug-source data-count="220" @unless($post->exists) autofocus @endunless>
                @error('title')<em>{{ $message }}</em>@enderror
            </label>

            <label class="nf-field @error('slug') invalid @enderror">
                <span>Đường dẫn bài viết</span>
                <div class="nf-slug">
                    <small>/tin-tuc-su-kien/</small>
                    <input type="text" name="slug" value="{{ old('slug', $post->slug) }}" maxlength="240" placeholder="tu-dong-tao-theo-tieu-de" data-slug-target @if($post->exists) data-slug-locked @endif>
                    <button type="button" data-slug-regen title="Tạo lại từ tiêu đề"><i class="fa-solid fa-rotate"></i></button>
                </div>
                <small>Tự tạo theo tiêu đề. Đổi đường dẫn của bài đã đăng sẽ làm liên kết cũ không còn truy cập được.</small>
                @error('slug')<em>{{ $message }}</em>@enderror
            </label>

            <label class="nf-field @error('excerpt') invalid @enderror">
                <span>Tóm tắt <small class="nf-count" data-count-for="excerpt"></small></span>
                <textarea name="excerpt" rows="3" maxlength="700" placeholder="1–3 câu giới thiệu bài viết; hiển thị dưới tiêu đề, trong danh sách tin và khi chia sẻ lên mạng xã hội." data-count="700">{{ old('excerpt', $post->excerpt) }}</textarea>
                @error('excerpt')<em>{{ $message }}</em>@enderror
            </label>
        </section>

        <section class="nf-card nf-editor">
            <header><span><i class="fa-solid fa-pen-nib"></i></span><div><h2>Nội dung bài viết <b style="color:#d92d20">*</b></h2><p>Có thể chèn ảnh, bảng, liên kết trực tiếp trong trình soạn thảo.</p></div></header>
            <div class="nf-field @error('content') invalid @enderror">
                <textarea id="post-content" name="content" data-upload-url="{{ route('admin.media.upload') }}">{{ old('content', $post->content) }}</textarea>
                @error('content')<em>{{ $message }}</em>@enderror
            </div>
        </section>

        <details class="nf-details" @if($errors->hasAny(['video_url', 'keywords', 'tags', 'layout_id'])) open @endif>
            <summary><i class="fa-solid fa-sliders" style="color:#0b3d91"></i> Video, từ khóa và tùy chọn khác <small>Không bắt buộc</small></summary>
            <div>
                <label class="nf-field @error('video_url') invalid @enderror">
                    <span>Video YouTube / Vimeo</span>
                    <input type="url" name="video_url" value="{{ old('video_url', $post->video_url) }}" maxlength="500" placeholder="https://www.youtube.com/watch?v=...">
                    <small>Video được nhúng ngay dưới nội dung bài viết.</small>
                    @error('video_url')<em>{{ $message }}</em>@enderror
                </label>
                <div class="nf-grid-2">
                    <label class="nf-field @error('keywords') invalid @enderror">
                        <span>Từ khóa</span>
                        <input type="text" name="keywords" value="{{ old('keywords', $post->keywords) }}" maxlength="1000" placeholder="khởi nghiệp, học sinh, sinh viên">
                        <small>Phân tách bằng dấu phẩy.</small>
                    </label>
                    <label class="nf-field @error('tags') invalid @enderror">
                        <span>Thẻ (tag)</span>
                        <input type="text" name="tags" value="{{ old('tags', $post->tags) }}" maxlength="1000" placeholder="svstartup, cuộc thi">
                        <small>Phân tách bằng dấu phẩy.</small>
                    </label>
                </div>
                <div class="nf-grid-2">
                    <label class="nf-field">
                        <span>Trình bày ảnh trong bài</span>
                        <select name="layout_id">
                            <option value="">Ảnh minh họa ở đầu bài</option>
                            <option value="1" @selected(old('layout_id', $post->layout_id) == 1)>Bố cục 1 cột</option>
                            <option value="2" @selected(old('layout_id', $post->layout_id) == 2)>Bố cục 2 cột</option>
                            <option value="3" @selected(old('layout_id', $post->layout_id) == 3)>Bố cục toàn màn hình</option>
                        </select>
                    </label>
                    <div class="nf-field">
                        <span>Tính năng bài viết</span>
                        <div class="nf-checks">
                            <input type="hidden" name="allow_comments" value="0"><label><input type="checkbox" name="allow_comments" value="1" @checked(old('allow_comments', $post->allow_comments ?? true))> Cho phép bình luận</label>
                            <input type="hidden" name="allow_print" value="0"><label><input type="checkbox" name="allow_print" value="1" @checked(old('allow_print', $post->allow_print ?? true))> Cho phép in</label>
                            <input type="hidden" name="allow_send" value="0"><label><input type="checkbox" name="allow_send" value="1" @checked(old('allow_send', $post->allow_send ?? true))> Cho phép gửi qua email</label>
                            <input type="hidden" name="keep_copyright" value="0"><label><input type="checkbox" name="keep_copyright" value="1" @checked(old('keep_copyright', $post->keep_copyright ?? true))> Giữ bản quyền khi sao chép</label>
                        </div>
                    </div>
                </div>
            </div>
        </details>
    </div>

    <aside class="nf-side">
        <section class="nf-card">
            <header><span><i class="fa-solid fa-paper-plane"></i></span><div><h2>Đăng bài</h2></div></header>
            <div class="nf-status {{ $state }}"><i class="{{ $stateInfo[0] }}"></i><span>{{ $stateInfo[1] }}<small>{{ $stateInfo[2] }}</small></span></div>
            <label class="nf-field @error('published_at') invalid @enderror">
                <span>Thời gian đăng</span>
                <input type="datetime-local" name="published_at" value="{{ $publishedAt }}" data-publish-at>
                <small data-publish-hint>Để trống: đăng ngay khi bấm "Đăng bài". Chọn thời điểm trong tương lai để hẹn giờ.</small>
                @error('published_at')<em>{{ $message }}</em>@enderror
            </label>
            <label class="nf-field @error('expires_at') invalid @enderror">
                <span>Hết hạn hiển thị</span>
                <input type="datetime-local" name="expires_at" value="{{ $expiresAt }}">
                <small>Để trống nếu không có thời hạn. Hết hạn thì bài tự ẩn khỏi website.</small>
                @error('expires_at')<em>{{ $message }}</em>@enderror
            </label>
            <div class="nf-actions">
                <button type="submit" name="status" value="draft" class="nf-btn draft" formnovalidate><i class="fa-regular fa-floppy-disk"></i> {{ $post->exists && $post->status === 'published' ? 'Chuyển về nháp' : 'Lưu nháp' }}</button>
                <button type="submit" name="status" value="published" class="nf-btn primary" data-publish-button><i class="fa-solid fa-paper-plane"></i> <span>{{ $post->exists && $post->status === 'published' ? 'Cập nhật' : 'Đăng bài' }}</span></button>
            </div>
        </section>

        <section class="nf-card">
            <header><span><i class="fa-solid fa-folder-tree"></i></span><div><h2>Danh mục</h2></div></header>
            <label class="nf-field @error('news_category_id') invalid @enderror">
                <select name="news_category_id">
                    <option value="">— Chưa phân loại —</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) $categoryId === (string) $cat->id)>{{ $cat->depth_prefix }}{{ $cat->name }}@unless($cat->is_active) (đang ẩn)@endunless</option>
                    @endforeach
                </select>
                @if(empty($categories))<small>Chưa có danh mục. <a href="{{ route('admin.news-categories.create') }}" target="_blank">Tạo danh mục</a></small>@endif
                @error('news_category_id')<em>{{ $message }}</em>@enderror
            </label>
            <div class="nf-field">
                <span>Nhóm tin</span>
                <div class="nf-segment">
                    <label><input type="radio" name="post_group" value="" @checked($group === '')><span>Thường</span></label>
                    <label><input type="radio" name="post_group" value="featured" @checked($group === 'featured')><span>Tiêu điểm</span></label>
                    <label><input type="radio" name="post_group" value="latest" @checked($group === 'latest')><span>Mới nhất</span></label>
                </div>
            </div>
            <input type="hidden" name="featured_on_homepage" value="0">
            <label class="nf-switch">
                <input type="checkbox" name="featured_on_homepage" value="1" @checked(old('featured_on_homepage', $post->featured_on_homepage))>
                <i></i>
                <span><b>Hoạt động nổi bật</b><small>Đánh dấu bài nổi bật trên trang chủ.</small></span>
            </label>
        </section>

        <section class="nf-card">
            <header><span><i class="fa-regular fa-image"></i></span><div><h2>Ảnh đại diện</h2><p>Tỉ lệ 16:9, hiển thị ở danh sách tin và khi chia sẻ.</p></div></header>
            <input type="hidden" name="featured_image_id" id="featured-image-id" value="{{ old('featured_image_id', $post->featured_image_id) }}">
            <div id="featured-preview" @class(['nf-image', 'media-modal-open', 'has-image' => $post->featuredImage]) role="button" tabindex="0">
                @if($post->featuredImage)
                    <img src="{{ $post->featuredImage->url }}" alt="{{ $post->featuredImage->alt_text }}">
                @else
                    <span><i class="fa-solid fa-cloud-arrow-up"></i>Bấm để chọn hoặc tải ảnh</span>
                @endif
            </div>
            <div class="nf-image-actions">
                <button type="button" class="nf-btn ghost" data-open-featured><i class="fa-regular fa-images"></i> Chọn ảnh</button>
                <button type="button" class="nf-btn danger" id="remove-featured" @if(!$post->featuredImage) hidden @endif><i class="fa-regular fa-trash-can"></i> Bỏ ảnh</button>
            </div>
        </section>
    </aside>
</form>

{{-- Media Modal --}}
<div id="media-modal" class="media-modal" data-upload-url="{{ route('admin.media.upload') }}" aria-hidden="true">
    <div class="media-modal-backdrop" data-close-media></div>
    <section class="media-modal-dialog" role="dialog" aria-modal="true" aria-label="Chọn ảnh đại diện">
        <header>
            <div><h2>Ảnh đại diện</h2><p>Tải ảnh mới hoặc chọn ảnh đã có trong thư viện.</p></div>
            <button type="button" data-close-media aria-label="Đóng">×</button>
        </header>
        <div class="media-tabs">
            <button class="active" type="button" data-media-tab="library">Thư viện ảnh</button>
            <button type="button" data-media-tab="upload">Tải ảnh mới</button>
        </div>
        <div class="media-tab-pane active" data-media-pane="library">
            <div id="modal-media-grid" class="modal-media-grid">
                @forelse($images as $image)
                <button type="button" class="modal-media-item {{ old('featured_image_id', $post->featured_image_id) == $image->id ? 'selected' : '' }}" data-media-id="{{ $image->id }}" data-media-url="{{ $image->url }}" data-media-name="{{ $image->name }}">
                    <img src="{{ $image->url }}" alt="{{ $image->alt_text }}" loading="lazy">
                    <span>{{ $image->name }}</span>
                </button>
                @empty
                <p style="grid-column:1/-1;margin:0;padding:24px;text-align:center;color:#667085">Thư viện chưa có ảnh. Chuyển sang tab "Tải ảnh mới".</p>
                @endforelse
            </div>
        </div>
        <div class="media-tab-pane" data-media-pane="upload">
            <input id="featured-upload" type="file" accept="image/*" style="display:none;">
            <div class="wp-upload-box" style="border:2px dashed #d0d5dd;border-radius:12px;padding:40px;text-align:center;cursor:pointer;background:#f9fafb;" onclick="document.getElementById('featured-upload').click();">
                <i class="fa-solid fa-cloud-arrow-up" style="font-size:42px;color:#98a2b3;display:block;margin-bottom:14px;"></i>
                <p style="margin:0;color:#475467;font-weight:600">Kéo thả ảnh vào đây hoặc bấm để chọn tệp</p>
                <small style="color:#98a2b3;display:block;margin-top:8px;">JPG, PNG, GIF, WEBP</small>
            </div>
            <div id="upload-progress" class="upload-progress" hidden style="margin-top:16px;padding:12px;background:#ecfdf3;border-radius:8px;color:#027a48;">
                <i class="fa-solid fa-spinner fa-spin"></i> Đang tải ảnh lên...
            </div>
        </div>
        <footer>
            <p id="selected-media-name" style="flex:1;font-size:13px;color:#667085;">{{ $post->featuredImage?->name ?: 'Chưa chọn ảnh' }}</p>
            <button class="btn" id="confirm-featured" type="button" {{ $post->featuredImage ? '' : 'disabled' }}>Đặt làm ảnh đại diện</button>
            <button class="btn secondary" type="button" data-close-media>Hủy</button>
        </footer>
    </section>
</div>

@include('admin.news.slug-script')
<script>
(() => {
    const form = document.querySelector('[data-post-form]');
    if (!form) return;
    // Đếm ký tự tiêu đề, tóm tắt.
    form.querySelectorAll('[data-count]').forEach(input => {
        const out = form.querySelector(`[data-count-for="${input.name}"]`);
        const max = Number(input.dataset.count);
        const update = () => { out.textContent = input.value.length + '/' + max; out.classList.toggle('warn', input.value.length > max * 0.9); };
        input.addEventListener('input', update); update();
    });
    // Nút "Chọn ảnh" mở cùng hộp thoại thư viện ảnh.
    form.querySelector('[data-open-featured]')?.addEventListener('click', () => document.querySelector('#featured-preview').click());
    document.querySelector('#featured-preview')?.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); e.currentTarget.click(); } });
    // Hẹn giờ: đổi nhãn nút khi chọn thời điểm trong tương lai.
    const at = form.querySelector('[data-publish-at]'), button = form.querySelector('[data-publish-button] span');
    const label = button.textContent;
    const update = () => { button.textContent = at.value && new Date(at.value) > new Date() ? 'Hẹn giờ đăng' : label; };
    at.addEventListener('input', update); update();
})();
</script>
@endsection
