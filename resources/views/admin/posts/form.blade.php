@extends('layouts.admin')
@section('title', $post->exists ? 'Sửa bài viết' : 'Viết bài mới')
@section('content')

<div class="admin-title">
    <div>
        <h1>{{ $post->exists ? 'Sửa bài viết' : 'Viết bài mới' }}</h1>
    </div>
    <a class="btn secondary" href="{{ route('admin.posts.index') }}">
        <i class="fa-solid fa-arrow-left"></i> Quay lại
    </a>
</div>

<form method="post" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" style="background:#fff;border-radius:8px;overflow:hidden;">
    @csrf
    @if($post->exists) @method('put') @endif

    <div style="display:grid;grid-template-columns:1fr 280px;gap:0;min-height:600px;">

        {{-- Cột trái: form chính --}}
        <div style="padding:24px;border-right:1px solid #e5e7eb;">
            
            {{-- Tiêu đề --}}
            <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:16px;align-items:start;">
                <label style="font-size:13px;font-weight:500;padding-top:8px;">
                    Tiêu đề <span style="color:red;">*</span>
                </label>
                <div>
                    <input type="text" name="title" value="{{ old('title', $post->title) }}" required
                        style="width:100%;padding:8px 10px;border:1px solid #d1d5db;border-radius:4px;font-size:13px;">
                    @error('title')<span style="color:#dc3545;font-size:12px;display:block;margin-top:4px;">{{ $message }}</span>@enderror
                    <small style="color:#6b7280;font-size:11px;display:block;margin-top:4px;">Số ký tự: 0 | Nhập tiêu đề đủ 05 ký tự</small>
                </div>
            </div>

            {{-- Liên kết tĩnh --}}
            <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:16px;align-items:start;">
                <label style="font-size:13px;font-weight:500;padding-top:8px;">Liên kết tĩnh:</label>
                <div style="display:flex;gap:8px;align-items:center;">
                    <input type="text" name="slug" value="{{ old('slug', $post->slug) }}"
                        style="flex:1;padding:8px 10px;border:1px solid #d1d5db;border-radius:4px;font-size:13px;">
                    <button type="button" style="padding:8px 12px;border:1px solid #d1d5db;background:#fff;border-radius:4px;cursor:pointer;">
                        <i class="fa-solid fa-rotate-right" style="font-size:12px;"></i>
                    </button>
                    @error('slug')<span style="color:#dc3545;font-size:12px;display:block;margin-top:4px;">{{ $message }}</span>@enderror
                </div>
            </div>

            {{-- Thuộc dòng sự kiện --}}
            <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:16px;align-items:start;">
                <label style="font-size:13px;font-weight:500;padding-top:8px;">Thuộc dòng sự kiện:</label>
                <select name="news_category_id" style="padding:7px 10px;border:1px solid #d1d5db;border-radius:4px;font-size:13px;width:100%;">
                    <option value="">Chọn nhóm tin quan hệ: tư diễn</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(old('news_category_id', $post->news_category_id) == $cat->id)>
                        {{ $cat->depth_prefix }}{{ $cat->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            {{-- Hình minh họa --}}
            <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:16px;align-items:start;">
                <label style="font-size:13px;font-weight:500;padding-top:8px;">Hình minh họa</label>
                <div>
                    <input type="hidden" name="featured_image_id" id="featured-image-id" value="{{ old('featured_image_id', $post->featured_image_id) }}">
                    <div id="featured-preview" style="width:150px;height:100px;border:1px solid #d1d5db;border-radius:4px;background:#f9fafb;display:flex;align-items:center;justify-content:center;margin-bottom:8px;overflow:hidden;">
                        @if($post->featuredImage)
                            <img src="{{ $post->featuredImage->url }}" style="max-width:100%;max-height:100%;object-fit:cover;">
                        @else
                            <i class="fa-regular fa-image" style="font-size:32px;color:#d1d5db;"></i>
                        @endif
                    </div>
                    <button type="button" class="media-modal-open" style="padding:6px 12px;border:1px solid #d1d5db;background:#fff;border-radius:4px;font-size:12px;cursor:pointer;">
                        Chọn hình ảnh
                    </button>
                </div>
            </div>

            {{-- Chú thích cho hình --}}
            <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:16px;align-items:start;">
                <label style="font-size:13px;font-weight:500;padding-top:8px;">Chú thích cho hình</label>
                <input type="text" name="excerpt" value="{{ old('excerpt', $post->excerpt) }}"
                    style="width:100%;padding:8px 10px;border:1px solid #d1d5db;border-radius:4px;font-size:13px;">
            </div>

            {{-- Trình bày hình trong bài viết --}}
            <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:24px;align-items:start;">
                <label style="font-size:13px;font-weight:500;padding-top:8px;">Trình bày hình trong bài viết</label>
                <select name="layout_id" style="padding:7px 10px;border:1px solid #d1d5db;border-radius:4px;font-size:13px;width:100%;">
                    <option value="">Hiển thị ưỡng minh họa đầu</option>
                    <option value="1" @selected(old('layout_id', $post->layout_id) == 1)>Bố cục 1 cột</option>
                    <option value="2" @selected(old('layout_id', $post->layout_id) == 2)>Bố cục 2 cột</option>
                    <option value="3" @selected(old('layout_id', $post->layout_id) == 3)>Bố cục toàn màn hình</option>
                </select>
            </div>

            {{-- Nội dung bài viết --}}
            <div style="margin-bottom:16px;">
                <label style="font-size:13px;font-weight:500;display:block;margin-bottom:8px;">Nội dung bài viết <span style="color:red;">*</span></label>
                <textarea id="post-content" name="content" data-upload-url="{{ route('admin.media.upload') }}">{{ old('content', $post->content) }}</textarea>
                @error('content')<span style="color:#dc3545;font-size:12px;display:block;margin-top:4px;">{{ $message }}</span>@enderror
            </div>

            {{-- Buttons --}}
            <div style="margin-top:24px;padding-top:24px;border-top:1px solid #e5e7eb;display:flex;gap:12px;flex-wrap:wrap;">
                <button type="submit" name="status" value="draft" style="padding:10px 20px;background:#f97316;color:#fff;border:0;border-radius:4px;font-size:13px;font-weight:600;cursor:pointer;">
                    <i class="fa-solid fa-save"></i> Lưu bản nháp
                </button>
                <button type="submit" name="status" value="published" style="padding:10px 20px;background:#0b3d91;color:#fff;border:0;border-radius:4px;font-size:13px;font-weight:600;cursor:pointer;">
                    <i class="fa-solid fa-paper-plane"></i> Đăng bài viết
                </button>
                <a href="{{ route('admin.posts.index') }}" style="padding:10px 20px;background:#6b7280;color:#fff;border:0;border-radius:4px;font-size:13px;font-weight:600;text-decoration:none;display:inline-block;">
                    <i class="fa-solid fa-times"></i> Hủy
                </a>
            </div>
        </div>

        {{-- Sidebar bên phải: Checkboxes --}}
        <div style="background:#f9fafb;padding:16px;overflow-y:auto;max-height:800px;">
            
            {{-- Chuyên mục của bài viết --}}
            <div style="margin-bottom:20px;">
                <h3 style="font-size:13px;font-weight:600;margin:0 0 12px 0;color:#1f2937;">Chuyên mục của bài viết<span style="color:red;">*</span></h3>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="featured_on_homepage" value="1" @checked(old('featured_on_homepage', $post->featured_on_homepage))
                            style="width:14px;height:14px;">
                        <span>Hoạt động nổi bật</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="khai_quat_dat_duoc" value="1"
                            style="width:14px;height:14px;">
                        <span>Kết quả đạt được</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="su_kien_dien_hinh" value="1"
                            style="width:14px;height:14px;">
                        <span>Sự kiện điển hình</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="su_kien_svstartup" value="1"
                            style="width:14px;height:14px;">
                        <span>Sự kiện SVSTARTUP</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="tin_tuc" value="1"
                            style="width:14px;height:14px;">
                        <span>Tin tức</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="tin_khoi_nghiep" value="1"
                            style="width:14px;height:14px;">
                        <span>Tin khởi nghiệp</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="he_thong_van_ban" value="1"
                            style="width:14px;height:14px;">
                        <span>Hệ thống văn bản</span>
                    </label>
                </div>
            </div>

            {{-- Bài viết thuộc các nhóm tin --}}
            <div style="margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid #e5e7eb;">
                <h3 style="font-size:13px;font-weight:600;margin:0 0 12px 0;color:#1f2937;">Bài viết thuộc các nhóm tin</h3>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="radio" name="post_group" value="featured" @checked(old('post_group', $post->post_group) === 'featured')
                            style="width:14px;height:14px;">
                        <span>Tin tiêu điểm</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="radio" name="post_group" value="latest" @checked(old('post_group', $post->post_group) === 'latest')
                            style="width:14px;height:14px;">
                        <span>Tin mới nhất</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="radio" name="post_group" value="" @checked(old('post_group', $post->post_group) === '' || old('post_group', $post->post_group) === null)
                            style="width:14px;height:14px;">
                        <span>Không thuộc nhóm nào</span>
                    </label>
                </div>
            </div>

            {{-- Các keyword cho bài viết --}}
            <div style="margin-bottom:20px;">
                <h3 style="font-size:13px;font-weight:600;margin:0 0 8px 0;color:#1f2937;">Các keyword cho bài viết</h3>
                <input type="text" name="keywords" value="{{ old('keywords', $post->keywords) }}"
                    placeholder="keyword1, keyword2, keyword3..."
                    style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:4px;font-size:12px;">
                <small style="color:#6b7280;font-size:10px;display:block;margin-top:4px;">Phân tách bằng dấu phẩy</small>
            </div>

            {{-- Các tag cho bài viết --}}
            <div style="margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid #e5e7eb;">
                <h3 style="font-size:13px;font-weight:600;margin:0 0 8px 0;color:#1f2937;">Các tag cho bài viết</h3>
                <input type="text" name="tags" value="{{ old('tags', $post->tags) }}"
                    placeholder="tag1, tag2, tag3..."
                    style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:4px;font-size:12px;">
                <small style="color:#6b7280;font-size:10px;display:block;margin-top:4px;">Phân tách bằng dấu phẩy</small>
            </div>

            {{-- Cho phép thảo luận --}}
            <div style="margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid #e5e7eb;">
                <h3 style="font-size:13px;font-weight:600;margin:0 0 12px 0;color:#1f2937;">Cho phép thảo luận</h3>
                <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                    <input type="checkbox" name="allow_comments" value="1" @checked(old('allow_comments', $post->allow_comments ?? true))
                        style="width:14px;height:14px;">
                    <span>Cho phép bình luận</span>
                </label>
            </div>

            {{-- Tính năng mở rộng --}}
            <div style="margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid #e5e7eb;">
                <h3 style="font-size:13px;font-weight:600;margin:0 0 12px 0;color:#1f2937;">Tính năng mở rộng</h3>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="allow_print" value="1" @checked(old('allow_print', $post->allow_print ?? true))
                            style="width:14px;height:14px;">
                        <span>Cho phép in ấn</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="allow_send" value="1" @checked(old('allow_send', $post->allow_send ?? true))
                            style="width:14px;height:14px;">
                        <span>Cho phép gửi bài viết qua email</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="keep_copyright" value="1" @checked(old('keep_copyright', $post->keep_copyright ?? true))
                            style="width:14px;height:14px;">
                        <span>Giữ bản quyền khi copy</span>
                    </label>
                </div>
            </div>

            {{-- Thời gian đăng & hết hạn --}}
            <div style="margin-bottom:20px;">
                <h3 style="font-size:13px;font-weight:600;margin:0 0 8px 0;color:#1f2937;">Thời gian đăng</h3>
                <input type="datetime-local" name="published_at" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}"
                    style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:4px;font-size:12px;margin-bottom:12px;">
                
                <h3 style="font-size:13px;font-weight:600;margin:0 0 8px 0;color:#1f2937;">Thời gian hết hạn</h3>
                <input type="datetime-local" name="expires_at" value="{{ old('expires_at', $post->expires_at?->format('Y-m-d\TH:i')) }}"
                    style="width:100%;padding:6px 8px;border:1px solid #d1d5db;border-radius:4px;font-size:12px;">
                <small style="color:#6b7280;font-size:10px;display:block;margin-top:4px;">Để trống nếu không có thời hạn</small>
            </div>

        </div>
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

@endsection
