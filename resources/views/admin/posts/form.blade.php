@extends('layouts.admin')
@section('title', $post->exists ? 'Sửa bài viết' : 'Viết bài mới')
@section('content')

<div class="admin-title">
    <div>
        <h1>{{ $post->exists ? 'Sửa bài viết' : 'Viết bài mới' }}</h1>
        <p>Soạn nội dung và tối ưu cho người đọc.</p>
    </div>
    <a class="btn secondary" href="{{ route('admin.posts.index') }}">
        <i class="fa-solid fa-arrow-left"></i> Quay lại
    </a>
</div>

<form class="admin-form post-editor-form" method="post"
    action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}">
    @csrf
    @if($post->exists) @method('put') @endif

    <div class="post-editor-layout">

        {{-- Cột trái: nội dung --}}
        <section class="panel form-grid">
            <label class="field @error('title') error @enderror" style="grid-column:1/-1;">
                <span style="display:flex;align-items:center;gap:6px;font-size:13px;font-weight:600;margin-bottom:6px;">
                    Tiêu đề bài viết <span class="required">*</span>
                </span>
                <input name="title" value="{{ old('title', $post->title) }}"
                    data-slug-source required placeholder="Nhập tiêu đề bài viết..."
                    style="font-size:15px;padding:10px 12px;">
                @error('title')<span class="error-msg">{{ $message }}</span>@enderror
            </label>

            <label class="field @error('slug') error @enderror" style="grid-column:1/span 1;">
                <span style="font-size:12px;font-weight:600;margin-bottom:6px;display:block;color:#6b7280;">Đường dẫn SEO</span>
                <input name="slug" value="{{ old('slug', $post->slug) }}"
                    data-slug-target data-has-saved-slug="{{ $post->slug ? 'true' : 'false' }}"
                    placeholder="tu-dong-tao-theo-tieu-de" style="font-size:13px;padding:8px 10px;">
                @error('slug')<span class="error-msg">{{ $message }}</span>@enderror
            </label>

            <label class="field @error('video_url') error @enderror" style="grid-column:2/span 1;">
                <span style="font-size:12px;font-weight:600;margin-bottom:6px;display:block;color:#6b7280;">Link video (YouTube/Vimeo)</span>
                <input name="video_url" value="{{ old('video_url', $post->video_url) }}"
                    placeholder="https://www.youtube.com/watch?v=..." style="font-size:13px;padding:8px 10px;">
                @error('video_url')<span class="error-msg">{{ $message }}</span>@enderror
            </label>

            <label class="field @error('excerpt') error @enderror" style="grid-column:2/span 1;">
                <span style="font-size:12px;font-weight:600;margin-bottom:6px;display:block;color:#6b7280;">Mô tả ngắn</span>
                <textarea name="excerpt" rows="2" maxlength="700"
                    placeholder="Đoạn giới thiệu ngắn..."
                    style="font-size:13px;padding:8px 10px;resize:vertical;">{{ old('excerpt', $post->excerpt) }}</textarea>
                @error('excerpt')<span class="error-msg">{{ $message }}</span>@enderror
            </label>

            <label class="field span-2 @error('content') error @enderror">
                Nội dung bài viết <span class="required">*</span>
            </label>
            <div class="span-2">
                <textarea id="post-content" name="content"
                    data-upload-url="{{ route('admin.media.upload') }}">{{ old('content', $post->content) }}</textarea>
            </div>
            @error('content')<span class="error-msg span-2">{{ $message }}</span>@enderror

            {{-- File đính kèm - compact with tab switching --}}
            <details class="span-2" style="margin-top:16px;border:1px solid #e5e7eb;border-radius:8px;padding:0;overflow:hidden;" open>
                <summary style="padding:12px 16px;cursor:pointer;background:#f9fafb;font-weight:600;font-size:14px;display:flex;align-items:center;gap:8px;user-select:none;">
                    <i class="fa-solid fa-paperclip"></i> File đính kèm
                    <span style="font-weight:400;color:#6b7280;font-size:13px;">(ảnh, video, PDF)</span>
                    <i class="fa-solid fa-chevron-down" style="margin-left:auto;font-size:12px;transition:.2s;"></i>
                </summary>
                
                <div style="padding:16px;border-top:1px solid #e5e7eb;">
                    <div id="attachments-container">
                        @foreach($post->attachments ?? [] as $attachment)
                        <input type="hidden" name="attachment_ids[]" value="{{ $attachment->id }}">
                        @endforeach
                    </div>
                    
                    {{-- Tab buttons --}}
                    <div style="display:flex;gap:4px;margin-bottom:16px;border-bottom:2px solid #e5e7eb;">
                        <button type="button" class="attachment-tab active" data-tab="images" style="padding:8px 16px;border:0;background:transparent;cursor:pointer;font-size:13px;font-weight:600;color:#0b3d91;border-bottom:2px solid #0b3d91;margin-bottom:-2px;transition:all .2s;">
                            <i class="fa-solid fa-images"></i> Ảnh
                        </button>
                        <button type="button" class="attachment-tab" data-tab="video" style="padding:8px 16px;border:0;background:transparent;cursor:pointer;font-size:13px;font-weight:600;color:#6b7280;border-bottom:2px solid transparent;margin-bottom:-2px;transition:all .2s;">
                            <i class="fa-solid fa-film"></i> Video
                        </button>
                        <button type="button" class="attachment-tab" data-tab="pdf" style="padding:8px 16px;border:0;background:transparent;cursor:pointer;font-size:13px;font-weight:600;color:#6b7280;border-bottom:2px solid transparent;margin-bottom:-2px;transition:all .2s;">
                            <i class="fa-solid fa-file-pdf"></i> PDF
                        </button>
                    </div>
                    
                    {{-- Tab panels --}}
                    <div class="attachment-panel active" data-panel="images" style="display:block;min-height:80px;">
                        <input type="file" id="attachment-upload-image" accept="image/*" multiple hidden>
                        <button type="button" class="btn secondary" style="font-size:13px;width:100%;padding:10px;" onclick="document.getElementById('attachment-upload-image').click();">
                            <i class="fa-solid fa-cloud-arrow-up"></i> Chọn ảnh (có thể chọn nhiều)
                        </button>
                    </div>
                    
                    <div class="attachment-panel" data-panel="video" style="display:none;min-height:80px;">
                        <input type="file" id="attachment-upload-video" accept="video/*" hidden>
                        <button type="button" class="btn secondary" style="font-size:13px;width:100%;padding:10px;" onclick="document.getElementById('attachment-upload-video').click();">
                            <i class="fa-solid fa-cloud-arrow-up"></i> Chọn file video
                        </button>
                        <small style="display:block;margin-top:8px;color:#888;font-size:11px;">Hỗ trợ: MP4, MOV, AVI, WebM (tối đa 100MB)</small>
                    </div>
                    
                    <div class="attachment-panel" data-panel="pdf" style="display:none;min-height:80px;">
                        <input type="file" id="attachment-upload-pdf" accept="application/pdf" multiple hidden>
                        <button type="button" class="btn secondary" style="font-size:13px;width:100%;padding:10px;" onclick="document.getElementById('attachment-upload-pdf').click();">
                            <i class="fa-solid fa-cloud-arrow-up"></i> Chọn file PDF (có thể chọn nhiều)
                        </button>
                    </div>
                    
                    <div id="attachment-upload-progress" hidden style="margin-top:12px;padding:10px;background:#e7f4e9;border-radius:4px;color:#236436;font-size:13px;">
                        <i class="fa-solid fa-spinner fa-spin"></i> Đang tải...
                    </div>
                    
                    {{-- Preview grid --}}
                    <div id="attachments-preview" style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:16px;">
                        @foreach($post->attachments ?? [] as $attachment)
                        <div class="attachment-item" data-id="{{ $attachment->id }}" style="position:relative;border:1px solid #e5e7eb;border-radius:6px;padding:8px;background:#fff;">
                            @if(str_starts_with($attachment->mime_type, 'image/'))
                                <div style="width:100%;height:auto;background:#f9fafb;display:flex;align-items:center;justify-content:center;border-radius:4px;overflow:hidden;">
                                    <img src="{{ $attachment->url }}" alt="{{ $attachment->name }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                                </div>
                            @elseif(str_starts_with($attachment->mime_type, 'video/'))
                                <div style="width:100%;height:80px;background:#1a1a1a;display:flex;align-items:center;justify-content:center;border-radius:4px;">
                                    <i class="fa-solid fa-film" style="font-size:28px;color:#fff;"></i>
                                </div>
                            @elseif($attachment->mime_type === 'application/pdf')
                                <div style="width:100%;height:80px;background:#dc3545;display:flex;align-items:center;justify-content:center;border-radius:4px;">
                                    <i class="fa-solid fa-file-pdf" style="font-size:28px;color:#fff;"></i>
                                </div>
                            @endif
                            <button type="button" class="remove-attachment" data-id="{{ $attachment->id }}" 
                                style="position:absolute;top:4px;right:4px;background:rgba(220,53,69,0.95);color:white;border:0;width:22px;height:22px;border-radius:50%;cursor:pointer;font-size:14px;line-height:1;box-shadow:0 2px 4px rgba(0,0,0,0.2);">×</button>
                        </div>
                        @endforeach
                    </div>
                </div>
            </details>
        </section>

        {{-- Cột phải: sidebar --}}
        <aside>
            <section class="panel">
                <h2>Xuất bản</h2>
                <label class="field" style="margin-bottom:12px;">
                    Trạng thái
                    <select name="status">
                        <option value="draft" @selected(old('status', $post->status ?: 'draft') === 'draft')>Bản nháp</option>
                        <option value="published" @selected(old('status', $post->status) === 'published')>Đăng bài</option>
                    </select>
                </label>
                <label class="field">
                    Thời gian xuất bản
                    <input type="datetime-local" name="published_at"
                        value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}">
                    <small style="display:block;margin-top:4px;color:#888;font-size:11px;">Để trống sẽ đăng ngay khi chọn "Đăng bài".</small>
                </label>
            </section>

            <section class="panel">
                <h2>Phân loại</h2>
                <label class="field @error('news_category_id') error @enderror">
                    Danh mục tin tức
                    <select name="news_category_id">
                        <option value="">— Chọn danh mục —</option>
                        @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('news_category_id', $post->news_category_id) == $cat->id)>
                            {{ $cat->depth_prefix }}{{ $cat->name }}
                        </option>
                        @endforeach
                    </select>
                    @error('news_category_id')<span class="error-msg">{{ $message }}</span>@enderror
                </label>
            </section>

            {{-- Bài viết thuộc các nhóm tin --}}
            <section class="panel">
                <h2>Bài viết thuộc các nhóm tin</h2>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="radio" name="post_group" value="featured" 
                            @checked(old('post_group', $post->post_group) === 'featured')
                            style="width:16px;height:16px;cursor:pointer;">
                        <span style="font-size:13px;">Tin tiêu điểm</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="radio" name="post_group" value="latest" 
                            @checked(old('post_group', $post->post_group) === 'latest')
                            style="width:16px;height:16px;cursor:pointer;">
                        <span style="font-size:13px;">Tin mới nhất</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="radio" name="post_group" value="" 
                            @checked(old('post_group', $post->post_group) === '' || old('post_group', $post->post_group) === null)
                            style="width:16px;height:16px;cursor:pointer;">
                        <span style="font-size:13px;">Không thuộc nhóm nào</span>
                    </label>
                </div>
            </section>

            {{-- Keywords & Tags --}}
            <section class="panel">
                <h2>Các keyword cho bài viết</h2>
                <label class="field">
                    <input type="text" name="keywords" value="{{ old('keywords', $post->keywords) }}"
                        placeholder="keyword1, keyword2, keyword3..."
                        style="font-size:13px;padding:8px 10px;">
                    <small style="display:block;margin-top:4px;color:#888;font-size:11px;">Phân tách bằng dấu phẩy</small>
                </label>
            </section>

            <section class="panel">
                <h2>Các tag cho bài viết</h2>
                <label class="field">
                    <input type="text" name="tags" value="{{ old('tags', $post->tags) }}"
                        placeholder="tag1, tag2, tag3..."
                        style="font-size:13px;padding:8px 10px;">
                    <small style="display:block;margin-top:4px;color:#888;font-size:11px;">Phân tách bằng dấu phẩy</small>
                </label>
            </section>

            {{-- Cho phép thảo luận --}}
            <section class="panel">
                <h2>Cho phép thảo luận</h2>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="allow_comments" value="1"
                            @checked(old('allow_comments', $post->allow_comments ?? true))
                            style="width:16px;height:16px;cursor:pointer;">
                        <span style="font-size:13px;">Cho phép bình luận</span>
                    </label>
                </div>
            </section>

            {{-- Tính năng mở rộng --}}
            <section class="panel">
                <h2>Tính năng mở rộng</h2>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="featured_on_homepage" value="1"
                            @checked(old('featured_on_homepage', $post->featured_on_homepage))
                            style="width:16px;height:16px;cursor:pointer;">
                        <span style="font-size:13px;">Hiển thị trên trang chủ</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="allow_print" value="1"
                            @checked(old('allow_print', $post->allow_print ?? true))
                            style="width:16px;height:16px;cursor:pointer;">
                        <span style="font-size:13px;">Cho phép in ấn</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="allow_send" value="1"
                            @checked(old('allow_send', $post->allow_send ?? true))
                            style="width:16px;height:16px;cursor:pointer;">
                        <span style="font-size:13px;">Cho phép gửi bài viết qua email</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="keep_copyright" value="1"
                            @checked(old('keep_copyright', $post->keep_copyright ?? true))
                            style="width:16px;height:16px;cursor:pointer;">
                        <span style="font-size:13px;">Giữ bản quyền khi copy</span>
                    </label>
                </div>
            </section>

            {{-- Chọn bố cục --}}
            <section class="panel">
                <h2>Chọn bố cục của bài viết</h2>
                <label class="field">
                    <select name="layout_id" style="font-size:13px;">
                        <option value="">— Mặc định —</option>
                        <option value="1" @selected(old('layout_id', $post->layout_id) == 1)>Bố cục 1 cột</option>
                        <option value="2" @selected(old('layout_id', $post->layout_id) == 2)>Bố cục 2 cột</option>
                        <option value="3" @selected(old('layout_id', $post->layout_id) == 3)>Bố cục toàn màn hình</option>
                    </select>
                </label>
            </section>

            {{-- Thời gian hết hạn --}}
            <section class="panel">
                <h2>Thời gian hết hạn</h2>
                <label class="field">
                    <input type="datetime-local" name="expires_at"
                        value="{{ old('expires_at', $post->expires_at?->format('Y-m-d\TH:i')) }}"
                        style="font-size:13px;padding:8px 10px;">
                    <small style="display:block;margin-top:4px;color:#888;font-size:11px;">Để trống nếu không có thời hạn</small>
                </label>
            </section>

            <section class="panel">
                <h2>Ảnh đại diện</h2>
                <input id="featured-image-id" type="hidden" name="featured_image_id"
                    value="{{ old('featured_image_id', $post->featured_image_id) }}">
                <div id="featured-preview"
                    class="featured-preview {{ $post->featuredImage ? 'has-image' : '' }}"
                    style="height:180px;max-width:100%;margin-bottom:12px;">
                    @if($post->featuredImage)
                        <img src="{{ $post->featuredImage->url }}" alt="{{ $post->featuredImage->alt_text }}">
                    @else
                        <i class="fa-regular fa-image"></i>
                        <span>Chưa có ảnh đại diện</span>
                    @endif
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="media-modal-open btn secondary" style="font-size:13px;">
                        {{ $post->featuredImage ? 'Thay đổi ảnh' : 'Chọn ảnh đại diện' }}
                    </button>
                    <button type="button" id="remove-featured"
                        {{ $post->featuredImage ? '' : 'hidden' }}
                        style="background:#dc3545;color:white;border:0;padding:8px 14px;border-radius:4px;cursor:pointer;font-size:12px;">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </div>
                @error('featured_image_id')<span class="error-msg" style="display:block;margin-top:8px;">{{ $message }}</span>@enderror
            </section>

            <div class="form-actions" style="padding:0;">
                <button type="submit" class="btn">
                    <i class="fa-solid fa-check"></i> {{ $post->exists ? 'Cập nhật' : 'Lưu bài viết' }}
                </button>
                <a href="{{ route('admin.posts.index') }}" class="btn secondary">Hủy</a>
            </div>
        </aside>
    </div>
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
                @foreach($media as $image)
                <button type="button"
                    class="modal-media-item {{ old('featured_image_id', $post->featured_image_id) == $image->id ? 'selected' : '' }}"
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
            <p id="selected-media-name" style="flex:1;font-size:13px;color:#666;">
                {{ $post->featuredImage?->name ?: 'Chưa chọn ảnh' }}
            </p>
            <button class="btn" id="confirm-featured" type="button"
                {{ $post->featuredImage ? '' : 'disabled' }}>Đặt làm ảnh đại diện</button>
            <button class="btn secondary" type="button" data-close-media>Hủy</button>
        </footer>
    </section>
</div>

@push('styles')
<style>
.attachment-item { transition: box-shadow .15s; }
.attachment-item:hover { box-shadow: 0 2px 8px rgba(0,0,0,.12); }
#attachments-preview:empty { display: none !important; }
details[open] summary i.fa-chevron-down { transform: rotate(180deg); }
details summary::-webkit-details-marker { display: none; }
details summary { list-style: none; }
details summary:hover { background: #f3f4f6; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const uploadUrl  = '{{ route('admin.media.upload') }}';
    const csrfToken  = document.querySelector('meta[name="csrf-token"]')?.content;
    const preview    = document.getElementById('attachments-preview');
    const container  = document.getElementById('attachments-container');
    const progress   = document.getElementById('attachment-upload-progress');

    // ==================== TAB SWITCHING ====================
    document.querySelectorAll('.attachment-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            const targetPanel = tab.dataset.tab;
            
            // Switch active tab
            document.querySelectorAll('.attachment-tab').forEach(t => {
                t.classList.remove('active');
                t.style.color = '#6b7280';
                t.style.borderBottomColor = 'transparent';
            });
            tab.classList.add('active');
            tab.style.color = '#0b3d91';
            tab.style.borderBottomColor = '#0b3d91';
            
            // Show/hide panels
            document.querySelectorAll('.attachment-panel').forEach(p => {
                if (p.dataset.panel === targetPanel) {
                    p.classList.add('active');
                    p.style.display = 'block';
                } else {
                    p.classList.remove('active');
                    p.style.display = 'none';
                }
            });
        });
    });

    /** Render một attachment card vào preview */
    function addCard(media) {
        // Hidden input để submit
        const hidden = document.createElement('input');
        hidden.type  = 'hidden';
        hidden.name  = 'attachment_ids[]';
        hidden.value = media.id;
        container.appendChild(hidden);

        // Card preview (compact 4-column grid)
        const card = document.createElement('div');
        card.className   = 'attachment-item';
        card.dataset.id  = media.id;
        card.style.cssText = 'position:relative;border:1px solid #e5e7eb;border-radius:6px;padding:8px;background:#fff;';

        const mime = media.mime_type || '';
        let thumb = '';
        if (mime.startsWith('image/')) {
            thumb = `<div style="width:100%;height:auto;background:#f9fafb;display:flex;align-items:center;justify-content:center;border-radius:4px;overflow:hidden;">
                <img src="${media.url}" alt="${media.name}" style="max-width:100%;max-height:100%;object-fit:contain;">
            </div>`;
        } else if (mime.startsWith('video/')) {
            thumb = `<div style="width:100%;height:80px;background:#1a1a1a;display:flex;align-items:center;justify-content:center;border-radius:4px;"><i class="fa-solid fa-film" style="font-size:28px;color:#fff;"></i></div>`;
        } else if (mime === 'application/pdf') {
            thumb = `<div style="width:100%;height:80px;background:#dc3545;display:flex;align-items:center;justify-content:center;border-radius:4px;"><i class="fa-solid fa-file-pdf" style="font-size:28px;color:#fff;"></i></div>`;
        }

        card.innerHTML = `
            ${thumb}
            <button type="button" class="remove-attachment" data-id="${media.id}"
                style="position:absolute;top:4px;right:4px;background:rgba(220,53,69,0.95);color:white;border:0;width:22px;height:22px;border-radius:50%;cursor:pointer;font-size:14px;line-height:1;box-shadow:0 2px 4px rgba(0,0,0,0.2);">×</button>
        `;
        preview.appendChild(card);
        preview.style.display = 'grid';
    }

    /** Upload một File, trả về Promise<media> */
    function uploadFile(file) {
        const formData = new FormData();
        formData.append('upload', file);
        return fetch(uploadUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: formData,
        }).then(async res => {
            const json = await res.json();
            if (!res.ok) throw new Error(json.message || 'Upload thất bại.');
            return json.media;
        });
    }

    /** Xử lý khi người dùng chọn file */
    async function handleFiles(files) {
        if (!files.length) return;
        progress.hidden = false;

        const errors = [];
        for (const file of files) {
            try {
                const media = await uploadFile(file);
                addCard(media);
            } catch (e) {
                errors.push(`${file.name}: ${e.message}`);
            }
        }

        progress.hidden = true;
        if (errors.length) alert('Một số file tải lên thất bại:\n' + errors.join('\n'));
    }

    // Bind input[file] triggers
    ['image', 'video', 'pdf'].forEach(type => {
        const input = document.getElementById(`attachment-upload-${type}`);
        if (input) input.addEventListener('change', () => { handleFiles([...input.files]); input.value = ''; });
    });

    // Remove attachment
    document.addEventListener('click', e => {
        const btn = e.target.closest('.remove-attachment');
        if (!btn) return;
        const id = btn.dataset.id;
        // Xóa hidden input
        container.querySelectorAll(`input[value="${id}"]`).forEach(el => el.remove());
        // Xóa card
        btn.closest('.attachment-item').remove();
        // Ẩn grid nếu rỗng
        if (!preview.querySelector('.attachment-item')) preview.style.display = 'none';
    });

    // Drag & drop onto details element
    const detailsEl = document.querySelector('details:has(#attachments-preview)');
    if (detailsEl) {
        detailsEl.addEventListener('dragover', e => { e.preventDefault(); detailsEl.style.outline = '2px dashed #0b3d91'; });
        detailsEl.addEventListener('dragleave', () => { detailsEl.style.outline = ''; });
        detailsEl.addEventListener('drop', e => {
            e.preventDefault();
            detailsEl.style.outline = '';
            detailsEl.setAttribute('open', '');
            handleFiles([...e.dataTransfer.files]);
        });
    }
})();
</script>
@endpush
@endsection
