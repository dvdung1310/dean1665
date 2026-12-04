
<?php $__env->startSection('title', $post->exists ? 'Sửa bài viết' : 'Viết bài mới'); ?>
<?php $__env->startSection('content'); ?>

<style>
@media (max-width: 768px) {
    .post-form [style*="grid-template-columns"] {
        grid-template-columns: 1fr !important;
    }
    .post-form [style*="margin-left:156px"] {
        margin-left: 0 !important;
    }
    #attachment-list {
        margin-left: 0 !important;
    }
    .post-form label {
        padding-top: 0 !important;
        margin-bottom: 8px;
    }
    .admin-title {
        flex-direction: column;
        gap: 12px;
    }
    .admin-title h1 {
        font-size: 20px !important;
    }
    .post-form > div > div:first-child {
        padding: 16px !important;
    }
    .post-form [style*="border-left:1px solid"] {
        border-left: none !important;
        border-top: 1px solid #e5e7eb !important;
        margin-top: 20px;
    }
    .attachment-item {
        flex-direction: column !important;
        align-items: flex-start !important;
    }
    .attachment-item > div:last-child {
        width: 100%;
    }
}
</style>

<div class="admin-title">
    <div>
        <h1><?php echo e($post->exists ? 'Sửa bài viết' : 'Viết bài mới'); ?></h1>
    </div>
    <a class="btn secondary" href="<?php echo e(route('admin.posts.index')); ?>">
        <i class="fa-solid fa-arrow-left"></i> Quay lại
    </a>
</div>

<form method="post" action="<?php echo e($post->exists ? route('admin.posts.update', $post) : route('admin.posts.store')); ?>" class="post-form" style="background:#fff;border-radius:8px;overflow:hidden;">
    <?php echo csrf_field(); ?>
    <?php if($post->exists): ?> <?php echo method_field('put'); ?> <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:start;max-width:100%;overflow-x:hidden;">

        
        <div style="padding:24px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;min-width:0;">
            
            
            <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:16px;align-items:start;">
                <label style="font-size:13px;font-weight:500;padding-top:8px;">
                    Tiêu đề <span style="color:red;">*</span>
                </label>
                <div>
                    <input type="text" name="title" value="<?php echo e(old('title', $post->title)); ?>" required
                        style="width:100%;padding:8px 10px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;">
                    <?php $__errorArgs = ['title'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span style="color:#dc3545;font-size:12px;display:block;margin-top:4px;"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <small style="color:#6b7280;font-size:11px;display:block;margin-top:4px;">Số ký tự: 0 | Nhập tiêu đề đủ 05 ký tự</small>
                </div>
            </div>

            
            <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:16px;align-items:start;">
                <label style="font-size:13px;font-weight:500;padding-top:8px;">Liên kết tĩnh:</label>
                <div style="display:flex;gap:8px;align-items:center;">
                    <input type="text" name="slug" value="<?php echo e(old('slug', $post->slug)); ?>"
                        style="flex:1;padding:8px 10px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;">
                    <button type="button" id="slug-refresh-btn" style="padding:8px 12px;border:1px solid #d1d5db !important;background:#fff;border-radius:4px;cursor:pointer;">
                        <i class="fa-solid fa-rotate-right" style="font-size:12px;"></i>
                    </button>
                    <?php $__errorArgs = ['slug'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span style="color:#dc3545;font-size:12px;display:block;margin-top:4px;"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>

            
            <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:16px;align-items:start;">
                <label style="font-size:13px;font-weight:500;padding-top:8px;">Hình minh họa</label>
                <div>
                    <input type="hidden" name="featured_image_id" id="featured-image-id" value="<?php echo e(old('featured_image_id', $post->featured_image_id)); ?>">
                    <div id="featured-preview" style="width:150px;height:100px;border:1px solid #d1d5db !important;border-radius:4px;background:#f9fafb;display:flex;align-items:center;justify-content:center;margin-bottom:8px;overflow:hidden;">
                        <?php if($post->featuredImage): ?>
                            <img src="<?php echo e($post->featuredImage->url); ?>" style="max-width:100%;max-height:100%;object-fit:cover;">
                        <?php else: ?>
                            <i class="fa-regular fa-image" style="font-size:32px;color:#d1d5db;"></i>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="media-modal-open" style="padding:6px 12px;border:1px solid #d1d5db !important;background:#fff;border-radius:4px;font-size:12px;cursor:pointer;">
                        Chọn hình ảnh
                    </button>
                </div>
            </div>

            
            <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:16px;align-items:start;">
                <label style="font-size:13px;font-weight:500;padding-top:8px;">Chú thích cho hình</label>
                <input type="text" name="excerpt" value="<?php echo e(old('excerpt', $post->excerpt)); ?>"
                    style="width:100%;padding:8px 10px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;">
            </div>

            
            <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:16px;align-items:start;">
                <label style="font-size:13px;font-weight:500;padding-top:8px;">Trình bày hình trong bài viết</label>
                <select name="layout_id" style="padding:7px 10px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;width:100%;">
                    <option value="">Hiển thị dưới phần mở đầu</option>
                    <option value="1" <?php if(old('layout_id', $post->layout_id) == 1): echo 'selected'; endif; ?>>Bố cục 1 cột</option>
                    <option value="2" <?php if(old('layout_id', $post->layout_id) == 2): echo 'selected'; endif; ?>>Bố cục 2 cột</option>
                    <option value="3" <?php if(old('layout_id', $post->layout_id) == 3): echo 'selected'; endif; ?>>Bố cục toàn màn hình</option>
                </select>
            </div>

            
            <div style="margin-bottom:16px;">
                <label style="font-size:13px;font-weight:500;display:block;margin-bottom:6px;">
                    Giới thiệu ngắn gọn
                    <span style="font-weight:400;font-style:italic;color:#6b7280;font-size:11px;">(Hiển thị đối với mọi đối tượng kể cả khi không được phân quyền)</span>
                </label>
                <textarea name="introduction" rows="4"
                    style="width:100%;padding:8px 10px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;resize:vertical;"><?php echo e(old('introduction', $post->introduction ?? '')); ?></textarea>
            </div>

            
            <div style="margin-bottom:16px;">
                <label style="font-size:13px;font-weight:500;display:block;margin-bottom:6px;">
                    Nội dung chi tiết <span style="color:red;">*</span>
                    <span style="font-weight:400;font-style:italic;color:#6b7280;font-size:11px;">(Chỉ hiển thị đối với những đối tượng được phép xem)</span>
                </label>
                <textarea id="post-content" name="content" data-upload-url="<?php echo e(route('admin.media.upload')); ?>"><?php echo e(old('content', $post->content)); ?></textarea>
                <?php $__errorArgs = ['content'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><span style="color:#dc3545;font-size:12px;display:block;margin-top:4px;"><?php echo e($message); ?></span><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            
            <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:16px;align-items:start;">
                <label style="font-size:13px;font-weight:500;padding-top:8px;">
                    File đính kèm <a href="#" id="btn-add-attachment" style="color:#0b3d91;font-weight:600;font-size:12px;">[Thêm]</a>
                </label>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                    <input type="text" id="attachment-filename" readonly placeholder="Chưa chọn file"
                        style="flex:1;padding:7px 10px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;background:#f9fafb;">
                    <button type="button" id="btn-choose-file"
                        style="padding:7px 14px;background:#0b7cbf;color:#fff;border:0;border-radius:4px;font-size:12px;font-weight:600;cursor:pointer;">
                        Chọn file
                    </button>
                    <button type="button" id="btn-clear-file"
                        style="padding:7px 14px;background:#dc3545;color:#fff;border:0;border-radius:4px;font-size:12px;font-weight:600;cursor:pointer;">
                        Xóa
                    </button>
                    <input type="file" id="attachment-file-input" style="display:none;" multiple 
                        accept=".doc,.docx,.xls,.xlsx,.pdf,.mp4,.avi,.mov,.wmv,.jpg,.jpeg,.png,.gif,.webp,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/pdf,video/*,image/*">
                </div>
            </div>
            
            <div id="attachment-list" 
                 <?php if($post->exists && $post->attachments->count()): ?> 
                     style="display:block;margin-left:156px;margin-bottom:16px;" 
                 <?php else: ?> 
                     style="display:none;margin-left:156px;margin-bottom:16px;" 
                 <?php endif; ?>>
                <?php if($post->exists && $post->attachments->count()): ?>
                    <?php $__currentLoopData = $post->attachments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attachment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $ext = pathinfo($attachment->name, PATHINFO_EXTENSION);
                        $mime = $attachment->mime_type ?? '';
                        $isImage = str_starts_with($mime, 'image/');
                        $isVideo = str_starts_with($mime, 'video/');
                        $isPDF = $mime === 'application/pdf';
                        $isWord = str_contains($mime, 'word');
                        $isExcel = str_contains($mime, 'excel') || str_contains($mime, 'spreadsheet');
                    ?>
                    <div class="attachment-item" data-id="<?php echo e($attachment->id); ?>" style="display:flex;align-items:center;gap:10px;padding:8px 12px;border:1px solid #e5e7eb;border-radius:4px;margin-bottom:8px;background:#fff;">
                        
                        <?php if($isImage): ?>
                            <img src="<?php echo e($attachment->url); ?>" style="width:48px;height:48px;object-fit:cover;border-radius:4px;border:1px solid #e5e7eb;cursor:pointer;" onclick="previewImage('<?php echo e($attachment->url); ?>', '<?php echo e(addslashes($attachment->name)); ?>')">
                        <?php elseif($isVideo): ?>
                            <div style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;background:#8b5cf6;color:#fff;border-radius:4px;font-size:20px;"><i class="fa-solid fa-video"></i></div>
                        <?php elseif($isPDF): ?>
                            <div style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;background:#ef4444;color:#fff;border-radius:4px;font-size:20px;cursor:pointer;" onclick="previewPDF('<?php echo e($attachment->url); ?>', '<?php echo e(addslashes($attachment->name)); ?>')"><i class="fa-solid fa-file-pdf"></i></div>
                        <?php elseif($isWord): ?>
                            <div style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;background:#3b82f6;color:#fff;border-radius:4px;font-size:20px;"><i class="fa-solid fa-file-word"></i></div>
                        <?php elseif($isExcel): ?>
                            <div style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;background:#10b981;color:#fff;border-radius:4px;font-size:20px;"><i class="fa-solid fa-file-excel"></i></div>
                        <?php else: ?>
                            <div style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;background:#6b7280;color:#fff;border-radius:4px;font-size:20px;"><i class="fa-solid fa-file"></i></div>
                        <?php endif; ?>
                        
                        
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:13px;font-weight:500;color:#1f2937;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo e($attachment->name); ?></div>
                            <div style="font-size:11px;color:#6b7280;margin-top:2px;">
                                <?php echo e(number_format(($attachment->size ?? 0) / 1024, 2)); ?> KB · <?php echo e(strtoupper($ext)); ?>

                            </div>
                        </div>
                        
                        
                        <input type="hidden" name="attachment_ids[]" value="<?php echo e($attachment->id); ?>">
                        
                        
                        <button type="button" class="remove-existing-attachment" data-id="<?php echo e($attachment->id); ?>" style="padding:4px 10px;background:#ef4444;color:#fff;border:0;border-radius:3px;font-size:11px;cursor:pointer;white-space:nowrap;">
                            <i class="fa-solid fa-times"></i> Xóa
                        </button>
                    </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php endif; ?>
            </div>
            
            

            
            <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:16px;align-items:center;">
                <label style="font-size:13px;font-weight:500;">Nguồn tin:</label>
                <input type="text" name="source_name" value="<?php echo e(old('source_name', $post->source_name ?? '')); ?>"
                    style="width:100%;padding:7px 10px;border:1px solid #d1d5db !important;border-radius:4px;font-size:13px;">
            </div>

            
            <div style="display:grid;grid-template-columns:140px 1fr;gap:16px;margin-bottom:24px;align-items:center;">
                <label style="font-size:13px;font-weight:500;">Mở liên kết nguồn tin (nếu có)</label>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="source_link_new_tab" value="1"
                        <?php if(old('source_link_new_tab', $post->source_link_new_tab ?? false)): echo 'checked'; endif; ?>
                        style="width:16px;height:16px;">
                </label>
            </div>

            
            <div style="margin-bottom:24px;padding:16px;background:#f0f9ff;border:1px solid #bfdbfe !important;border-radius:6px;">
                <h4 style="font-size:13px;font-weight:600;margin:0 0 12px 0;color:#1e40af;display:flex;align-items:center;gap:6px;">
                    <i class="fa-solid fa-address-book"></i> Mọi thông tin vui lòng liên hệ
                </h4>
                
                
                <div style="margin-bottom:12px;">
                    <label style="font-size:12px;font-weight:500;display:flex;align-items:center;gap:6px;margin-bottom:4px;color:#1f2937;">
                        <i class="fa-solid fa-thumbs-up" style="color:#1877f2;"></i> Inbox fanpage:
                    </label>
                    <input type="text" name="contact_fanpage" value="<?php echo e(old('contact_fanpage', $post->contact_fanpage ?? '')); ?>"
                        placeholder="VD: Ngày Hội Khởi Nghiệp Quốc Gia của HSSV"
                        style="width:100%;padding:7px 10px;border:1px solid #d1d5db !important;border-radius:4px;font-size:12px;">
                </div>

                
                <div style="margin-bottom:0;">
                    <label style="font-size:12px;font-weight:500;display:flex;align-items:center;gap:6px;margin-bottom:4px;color:#1f2937;">
                        <i class="fa-solid fa-envelope" style="color:#ea4335;"></i> Email:
                    </label>
                    <input type="email" name="contact_email" value="<?php echo e(old('contact_email', $post->contact_email ?? 'btc.sv.startup@gmail.com')); ?>"
                        placeholder="email@example.com"
                        style="width:100%;padding:7px 10px;border:1px solid #d1d5db !important;border-radius:4px;font-size:12px;">
                </div>
            </div>

            
            <div style="margin-bottom:0;">
                <a href="#" id="toggle-advanced" onclick="toggleAdvanced(event)"
                    style="font-size:13px;font-weight:600;color:#0b3d91;text-decoration:none;display:inline-block;margin-bottom:0;padding:8px 0;">
                    ▲ Tùy chọn nâng cao
                </a>
            </div>
            <div id="advanced-panel" style="border-top:2px solid #e5e7eb !important;padding-top:16px;margin-bottom:0;">

                
                <div style="display:grid;grid-template-columns:140px 1fr;gap:0;margin-bottom:16px;align-items:start;border:1px solid #d1d5db !important;">
                    <div style="padding:8px 10px;background:#f9fafb;border-right:1px solid #d1d5db !important;font-size:13px;font-weight:500;">
                        Tùy chỉnh Tiêu đề site
                    </div>
                    <div style="display:flex;align-items:center;gap:0;">
                        <input type="text" name="seo_title" id="seo-title-input"
                            value="<?php echo e(old('seo_title', $post->seo_title ?? '')); ?>"
                            style="flex:1;padding:7px 10px;border:0;border-right:1px solid #d1d5db !important;font-size:13px;outline:none;">
                        <span id="seo-title-counter" style="font-size:11px;color:#6b7280;white-space:nowrap;padding:0 10px;">
                            Số ký tự: 0 &nbsp; Nên nhập tối đa 65 ký tự
                        </span>
                    </div>
                </div>

                
                <div style="display:grid;grid-template-columns:140px 1fr;gap:0;margin-bottom:24px;align-items:start;border:1px solid #d1d5db !important;">
                    <div style="padding:8px 10px;background:#f9fafb;border-right:1px solid #d1d5db !important;font-size:13px;font-weight:500;">
                        Mô tả của site:
                    </div>
                    <div style="padding:4px 0 0 0;">
                        <span id="seo-desc-counter" style="font-size:11px;color:#6b7280;font-style:italic;display:block;padding:4px 10px;">
                            Số ký tự: 0 &nbsp; Nên nhập tối đa 100 ký tự
                        </span>
                        <textarea name="seo_description" id="seo-desc-input" rows="5"
                            style="width:100%;padding:8px 10px;border:0;border-top:1px solid #d1d5db !important;font-size:13px;resize:vertical;display:block;box-sizing:border-box;"><?php echo e(old('seo_description', $post->seo_description ?? '')); ?></textarea>
                    </div>
                </div>

            </div>

            
            <div style="padding:16px 0;border-top:1px solid #e5e7eb !important;display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit" name="status" value="draft"
                    style="padding:9px 22px;background:#f97316;color:#fff;border:0;border-radius:4px;font-size:13px;font-weight:600;cursor:pointer;">
                    Lưu bản nháp
                </button>
                <button type="submit" name="status" value="pending_review"
                    style="padding:9px 22px;background:#0b7cbf;color:#fff;border:0;border-radius:4px;font-size:13px;font-weight:600;cursor:pointer;">
                    Chuyển duyệt bài
                </button>
                <button type="submit" name="status" value="pending_publish"
                    style="padding:9px 22px;background:#0b7cbf;color:#fff;border:0;border-radius:4px;font-size:13px;font-weight:600;cursor:pointer;">
                    Chuyển đăng bài
                </button>
                <button type="submit" name="status" value="published"
                    style="padding:9px 22px;background:#0b3d91;color:#fff;border:0;border-radius:4px;font-size:13px;font-weight:600;cursor:pointer;">
                    Đăng bài viết
                </button>
            </div>
        </div>

        
        <div style="background:#f9fafb;padding:16px;border-left:1px solid #e5e7eb !important;">
            
            
            <div style="margin-bottom:20px;">
                <h3 style="font-size:13px;font-weight:600;margin:0 0 12px 0;color:#1f2937;">Chuyên mục của bài viết<span style="color:red;">*</span></h3>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <?php $__empty_1 = true; $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="radio" name="news_category_id" value="<?php echo e($cat->id); ?>" 
                            <?php if(old('news_category_id', $post->news_category_id) == $cat->id): echo 'checked'; endif; ?>
                            style="width:14px;height:14px;">
                        <span><?php echo e($cat->name); ?></span>
                    </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p style="font-size:12px;color:#6b7280;font-style:italic;">Chưa có chuyên mục nào. <a href="<?php echo e(route('admin.news-categories.index')); ?>" style="color:#0066cc;">Thêm chuyên mục</a></p>
                    <?php endif; ?>
                </div>
            </div>

            
            <div style="margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid #e5e7eb !important;">
                <h3 style="font-size:13px;font-weight:600;margin:0 0 12px 0;color:#1f2937;">Bài viết thuộc các nhóm tin</h3>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="radio" name="post_group" value="featured" <?php if(old('post_group', $post->post_group) === 'featured'): echo 'checked'; endif; ?>
                            style="width:14px;height:14px;">
                        <span>Tin tiêu điểm</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="radio" name="post_group" value="latest" <?php if(old('post_group', $post->post_group) === 'latest'): echo 'checked'; endif; ?>
                            style="width:14px;height:14px;">
                        <span>Tin mới nhất</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="radio" name="post_group" value="" <?php if(old('post_group', $post->post_group) === '' || old('post_group', $post->post_group) === null): echo 'checked'; endif; ?>
                            style="width:14px;height:14px;">
                        <span>Không thuộc nhóm nào</span>
                    </label>
                </div>
            </div>

            
            <div style="margin-bottom:20px;">
                <h3 style="font-size:13px;font-weight:600;margin:0 0 8px 0;color:#1f2937;">Các keyword cho bài viết</h3>
                <input type="text" name="keywords" value="<?php echo e(old('keywords', $post->keywords)); ?>"
                    placeholder="keyword1, keyword2, keyword3..."
                    style="width:100%;padding:6px 8px;border:1px solid #d1d5db !important;border-radius:4px;font-size:12px;">
                <small style="color:#6b7280;font-size:10px;display:block;margin-top:4px;">Phân tách bằng dấu phẩy</small>
            </div>

            
            <div style="margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid #e5e7eb !important;">
                <h3 style="font-size:13px;font-weight:600;margin:0 0 8px 0;color:#1f2937;">Các tag cho bài viết</h3>
                <select name="tags[]" multiple 
                    style="width:100%;padding:8px;border:1px solid #d1d5db !important;border-radius:4px;font-size:12px;min-height:100px;">
                    <?php $__currentLoopData = $tags; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tag): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($tag->id); ?>" 
                        <?php if($post->exists && in_array($tag->id, old('tags', $post->tags()->pluck('tags.id')->toArray() ?? []))): ?> selected <?php endif; ?>>
                        <?php echo e($tag->name); ?>

                    </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <small style="color:#6b7280;font-size:10px;display:block;margin-top:4px;">Giữ Ctrl (Windows) hoặc Cmd (Mac) để chọn nhiều tags</small>
            </div>

            
            <div style="margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid #e5e7eb !important;">
                <h3 style="font-size:13px;font-weight:600;margin:0 0 12px 0;color:#1f2937;">Cho phép thảo luận</h3>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="allow_admin_control" value="1"
                            style="width:14px;height:14px;">
                        <span>Quản trị tối cao</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="allow_moderation" value="1"
                            style="width:14px;height:14px;">
                        <span>Điều hành chung</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="allow_module_update" value="1"
                            style="width:14px;height:14px;">
                        <span>Quản lý module</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="allow_comments" value="1"
                            <?php if(old('allow_comments', $post->allow_comments ?? true)): echo 'checked'; endif; ?>
                            style="width:14px;height:14px;">
                        <span>Thành viên chính thức</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="allow_new_members" value="1"
                            style="width:14px;height:14px;">
                        <span>Thành viên mới</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="allow_guest" value="1"
                            style="width:14px;height:14px;">
                        <span>Khách</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="allow_all" value="1"
                            style="width:14px;height:14px;">
                        <span>Tất cả</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="allow_bgk_semis" value="1"
                            style="width:14px;height:14px;">
                        <span>BGK vòng bán kết</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="allow_bgk_final" value="1"
                            style="width:14px;height:14px;">
                        <span>BGK Vòng Chung kết</span>
                    </label>
                </div>
            </div>

            
            <div style="margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid #e5e7eb !important;">
                <h3 style="font-size:13px;font-weight:600;margin:0 0 12px 0;color:#1f2937;">Tính năng mở rộng</h3>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="featured_on_homepage" value="1"
                            <?php if(old('featured_on_homepage', $post->featured_on_homepage ?? true)): echo 'checked'; endif; ?>
                            style="width:14px;height:14px;">
                        <span>Hiển thị trên trang chủ</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="allow_rating" value="1"
                            <?php if(old('allow_rating', true)): echo 'checked'; endif; ?>
                            style="width:14px;height:14px;">
                        <span>Cho phép xếp hạng</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="allow_send" value="1"
                            <?php if(old('allow_send', $post->allow_send ?? true)): echo 'checked'; endif; ?>
                            style="width:14px;height:14px;">
                        <span>Cho phép gửi bài viết</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="allow_print" value="1"
                            <?php if(old('allow_print', $post->allow_print ?? true)): echo 'checked'; endif; ?>
                            style="width:14px;height:14px;">
                        <span>Cho phép in bài viết</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="allow_save" value="1"
                            <?php if(old('allow_save', true)): echo 'checked'; endif; ?>
                            style="width:14px;height:14px;">
                        <span>Cho phép lưu bài viết</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="keep_copyright" value="1"
                            <?php if(old('keep_copyright', $post->keep_copyright ?? false)): echo 'checked'; endif; ?>
                            style="width:14px;height:14px;">
                        <span>Giữ bản quyền bài viết</span>
                    </label>
                </div>
            </div>

            
            <div style="margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid #e5e7eb !important;">
                <h3 style="font-size:13px;font-weight:600;margin:0 0 8px 0;color:#1f2937;">Chọn bố cục cho bài viết</h3>
                <input type="text" name="layout_name" value="Mặc định" readonly
                    style="width:100%;padding:7px 8px;border:1px solid #d1d5db !important;border-radius:4px;font-size:12px;background:#f9fafb;color:#6b7280;">
                <input type="hidden" name="layout_id" value="<?php echo e(old('layout_id', $post->layout_id)); ?>">
            </div>

            
            <div style="margin-bottom:20px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                    <h3 style="font-size:13px;font-weight:600;margin:0;color:#1f2937;">Thời gian đăng</h3>
                    <small style="color:#6b7280;font-size:10px;">(Ngày/tháng/năm giờ:phút)</small>
                </div>
                <input type="date" name="published_date"
                    value="<?php echo e(old('published_date', $post->published_at?->format('Y-m-d'))); ?>"
                    min="1970-01-01" max="2099-12-31"
                    style="width:100%;padding:7px 8px;border:1px solid #d1d5db !important;border-radius:4px;font-size:12px;margin-bottom:6px;">
                <div style="display:flex;gap:6px;align-items:center;">
                    <select name="published_hour" style="flex:1;padding:7px 8px;border:1px solid #d1d5db !important;border-radius:4px;font-size:12px;">
                        <?php for($h = 0; $h < 24; $h++): ?>
                        <option value="<?php echo e(str_pad($h,2,'0',STR_PAD_LEFT)); ?>"
                            <?php if(old('published_hour', $post->published_at?->format('H')) == str_pad($h,2,'0',STR_PAD_LEFT)): echo 'selected'; endif; ?>>
                            <?php echo e(str_pad($h,2,'0',STR_PAD_LEFT)); ?>

                        </option>
                        <?php endfor; ?>
                    </select>
                    <span style="color:#6b7280;font-size:16px;font-weight:600;">:</span>
                    <select name="published_minute" style="flex:1;padding:7px 8px;border:1px solid #d1d5db !important;border-radius:4px;font-size:12px;">
                        <?php for($m = 0; $m < 60; $m+=5): ?>
                        <option value="<?php echo e(str_pad($m,2,'0',STR_PAD_LEFT)); ?>"
                            <?php if(old('published_minute', $post->published_at?->format('i') ?? '00') == str_pad($m,2,'0',STR_PAD_LEFT)): echo 'selected'; endif; ?>>
                            <?php echo e(str_pad($m,2,'0',STR_PAD_LEFT)); ?>

                        </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            
            <div style="margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid #e5e7eb !important;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                    <h3 style="font-size:13px;font-weight:600;margin:0;color:#1f2937;">Thời gian hết hạn:</h3>
                    <small style="color:#6b7280;font-size:10px;">(Ngày/tháng/năm giờ:phút)</small>
                </div>
                <input type="date" name="expires_date"
                    value="<?php echo e(old('expires_date', $post->expires_at?->format('Y-m-d'))); ?>"
                    min="1970-01-01" max="2099-12-31"
                    style="width:100%;padding:7px 8px;border:1px solid #d1d5db !important;border-radius:4px;font-size:12px;margin-bottom:6px;">
                <div style="display:flex;gap:6px;align-items:center;margin-bottom:10px;">
                    <select name="expires_hour" style="flex:1;padding:7px 8px;border:1px solid #d1d5db !important;border-radius:4px;font-size:12px;">
                        <?php for($h = 0; $h < 24; $h++): ?>
                        <option value="<?php echo e(str_pad($h,2,'0',STR_PAD_LEFT)); ?>"
                            <?php if(old('expires_hour', $post->expires_at?->format('H') ?? '00') == str_pad($h,2,'0',STR_PAD_LEFT)): echo 'selected'; endif; ?>>
                            <?php echo e(str_pad($h,2,'0',STR_PAD_LEFT)); ?>

                        </option>
                        <?php endfor; ?>
                    </select>
                    <span style="color:#6b7280;font-size:16px;font-weight:600;">:</span>
                    <select name="expires_minute" style="flex:1;padding:7px 8px;border:1px solid #d1d5db !important;border-radius:4px;font-size:12px;">
                        <?php for($m = 0; $m < 60; $m+=5): ?>
                        <option value="<?php echo e(str_pad($m,2,'0',STR_PAD_LEFT)); ?>"
                            <?php if(old('expires_minute', $post->expires_at?->format('i') ?? '00') == str_pad($m,2,'0',STR_PAD_LEFT)): echo 'selected'; endif; ?>>
                            <?php echo e(str_pad($m,2,'0',STR_PAD_LEFT)); ?>

                        </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer;">
                    <input type="checkbox" name="archive_after_expire" value="1"
                        <?php if(old('archive_after_expire', $post->archive_after_expire ?? true)): echo 'checked'; endif; ?>
                        style="width:16px;height:16px;">
                    <span style="color:#0b3d91;font-weight:500;">Lưu trữ sau thời gian hết hạn</span>
                </label>
            </div>

            
            <div style="margin-bottom:20px;">
                <h3 style="font-size:13px;font-weight:600;margin:0 0 8px 0;color:#1f2937;">Tác giả bài viết:</h3>
                <input type="text" name="author_name" value="<?php echo e(old('author_name', $post->author_name ?? auth()->user()->name)); ?>"
                    style="width:100%;padding:7px 8px;border:1px solid #d1d5db !important;border-radius:4px;font-size:12px;">
                <small style="display:block;margin-top:4px;color:#6b7280;font-size:11px;font-style:italic;">
                    Để trống sẽ dùng tên người đăng
                </small>
            </div>

        </div>
    </div>
</form>


<div id="media-modal" class="media-modal" data-upload-url="<?php echo e(route('admin.media.upload')); ?>" aria-hidden="true">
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
                <?php $__currentLoopData = $media; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $image): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <button type="button"
                    class="modal-media-item <?php echo e(old('featured_image_id', $post->featured_image_id) == $image->id ? 'selected' : ''); ?>"
                    data-media-id="<?php echo e($image->id); ?>"
                    data-media-url="<?php echo e($image->url); ?>"
                    data-media-name="<?php echo e($image->name); ?>">
                    <img src="<?php echo e($image->url); ?>" alt="<?php echo e($image->alt_text); ?>">
                    <span><?php echo e($image->name); ?></span>
                </button>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
        <div class="media-tab-pane" data-media-pane="upload">
            <input id="featured-upload" type="file" accept="image/*" style="display:none;">
            <div class="wp-upload-box"
                style="border:2px dashed #ddd !important;border-radius:8px;padding:40px;text-align:center;cursor:pointer;background:#f9f9f9;"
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
                <?php echo e($post->featuredImage?->name ?: 'Chưa chọn ảnh'); ?>

            </p>
            <button class="btn" id="confirm-featured" type="button"
                <?php echo e($post->featuredImage ? '' : 'disabled'); ?>>Đặt làm ảnh đại diện</button>
            <button class="btn secondary" type="button" data-close-media>Hủy</button>
        </footer>
    </section>
</div>

<?php $__env->startPush('styles'); ?>
<style>
.tox-tinymce { width: 100% !important; border: 1px solid #d1d5db !important; border-radius: 4px !important; }
/* Force hide all floating/popup toolbars */
.tox-pop,
.tox-pop__dialog,
div[role="toolbar"].tox-toolbar-overlord,
.tox-toolbar-overlord > div,
.tox-editor-header > div:first-child { 
    display: none !important; 
    visibility: hidden !important;
    height: 0 !important;
    overflow: hidden !important;
}

/* Toast animations */
@keyframes slideIn {
    from { transform: translateX(400px); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}
@keyframes slideOut {
    from { transform: translateX(0); opacity: 1; }
    to { transform: translateX(400px); opacity: 0; }
}

/* Modal fade in */
@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('scripts'); ?>
<script src="https://cdn.tiny.cloud/1/7vcvi49h0xfqt2vk291iz4jcfni87y9h0gpobgm4fbsq2xla/tinymce/7/tinymce.min.js" referrerpolicy="origin"></script>
<script>
function toggleAdvanced(e) {
    e.preventDefault();
    const panel = document.getElementById('advanced-panel');
    const link  = document.getElementById('toggle-advanced');
    if (!panel || !link) return;
    const isOpen = panel.style.display !== 'none';
    panel.style.display = isOpen ? 'none' : 'block';
    link.textContent = (isOpen ? '▲' : '▼') + ' Tùy chọn nâng cao';
}

document.addEventListener('DOMContentLoaded', function() {
    'use strict';
    const CSRF       = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const UPLOAD_URL = '<?php echo e(route('admin.media.upload')); ?>';

    // 1. TINYMCE
    const contentTextarea = document.getElementById('post-content');
    if (contentTextarea) {
        // Remove any existing TinyMCE instance
        if (tinymce.get('post-content')) {
            tinymce.get('post-content').remove();
        }
        
        tinymce.init({
            selector: '#post-content',
            inline: false,
            height: 500,
            menubar: false,
            statusbar: false,
            branding: false,
            toolbar_sticky: false,
            toolbar_persist: false,
            promotion: false,
            contextmenu: false,
            quickbars_selection_toolbar: false,
            quickbars_insert_toolbar: false,
            plugins: 'lists link image table fullscreen',
            toolbar: 'undo redo | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image table | fullscreen',
            content_style: 'body { font-family: Arial, sans-serif; font-size: 14px; }',
            images_upload_handler: (blobInfo) => new Promise((resolve, reject) => {
                const fd = new FormData();
                fd.append('upload', blobInfo.blob(), blobInfo.filename());
                fetch(UPLOAD_URL, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                    body: fd,
                }).then(r => r.json()).then(json => {
                    if (json.url) resolve(json.url);
                    else reject(json.message || 'Upload thất bại');
                }).catch(() => reject('Lỗi upload ảnh'));
            }),
            setup: (editor) => {
                editor.on('change', () => editor.save());
            }
        });
    }

    // 2. AUTO SLUG & CHARACTER COUNTER
    const titleInput = document.querySelector('input[name="title"]');
    const slugInput  = document.querySelector('input[name="slug"]');
    
    if (titleInput && slugInput) {
        console.log('Auto-slug: initialized');
        
        function toSlug(str) {
            if (!str) return '';
            return str.toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g,'')
                .replace(/đ/g,'d')
                .replace(/Đ/g,'d')
                .replace(/[^a-z0-9\s-]/g,'')
                .trim()
                .replace(/\s+/g,'-')
                .replace(/-+/g,'-');
        }
        
        let userEdited = false;
        let isUpdating = false;
        
        titleInput.addEventListener('input', function() {
            if (!userEdited) {
                isUpdating = true;
                const newSlug = toSlug(titleInput.value);
                slugInput.value = newSlug;
                isUpdating = false;
                console.log('Slug updated:', newSlug);
            }
        });
        
        slugInput.addEventListener('input', function() {
            if (!isUpdating) {
                userEdited = true;
                console.log('User edited slug manually');
            }
        });
        
        const refreshBtn = document.getElementById('slug-refresh-btn');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', function(e) {
                e.preventDefault();
                isUpdating = true;
                const newSlug = toSlug(titleInput.value);
                slugInput.value = newSlug;
                userEdited = false;
                isUpdating = false;
                console.log('Slug refreshed:', newSlug);
            });
        }
        
        // Character counter
        const counter = titleInput.closest('div').querySelector('small');
        if (counter) {
            titleInput.addEventListener('input', function() {
                counter.textContent = 'So ky tu: ' + titleInput.value.length + ' | Nen nhap toi da 65 ky tu';
            });
        }
    }

    // 4. MEDIA MODAL
    const modal      = document.getElementById('media-modal');
    const hiddenId   = document.getElementById('featured-image-id');
    const previewBox = document.getElementById('featured-preview');
    const confirmBtn = document.getElementById('confirm-featured');
    const selName    = document.getElementById('selected-media-name');
    const uploadInp  = document.getElementById('featured-upload');
    const uploadProg = document.getElementById('upload-progress');
    let pending = { id: hiddenId?.value ?? null, url: null, name: null };

    document.querySelectorAll('.media-modal-open').forEach(b => b.addEventListener('click', () => {
        modal?.removeAttribute('aria-hidden'); document.body.style.overflow = 'hidden';
    }));
    function closeModal() { modal?.setAttribute('aria-hidden','true'); document.body.style.overflow = ''; }
    document.querySelectorAll('[data-close-media]').forEach(el => el.addEventListener('click', closeModal));
    document.querySelectorAll('[data-media-tab]').forEach(tab => tab.addEventListener('click', () => {
        const t = tab.dataset.mediaTab;
        document.querySelectorAll('[data-media-tab]').forEach(x => x.classList.remove('active'));
        document.querySelectorAll('[data-media-pane]').forEach(x => x.classList.remove('active'));
        tab.classList.add('active');
        document.querySelector(`[data-media-pane="${t}"]`)?.classList.add('active');
    }));
    document.querySelectorAll('.modal-media-item').forEach(item => item.addEventListener('click', () => {
        document.querySelectorAll('.modal-media-item').forEach(i => i.classList.remove('selected'));
        item.classList.add('selected');
        pending = { id: item.dataset.mediaId, url: item.dataset.mediaUrl, name: item.dataset.mediaName };
        if (selName) selName.textContent = pending.name;
        if (confirmBtn) confirmBtn.disabled = false;
    }));
    if (uploadInp) uploadInp.addEventListener('change', async () => {
        if (!uploadInp.files.length) return;
        uploadProg.hidden = false;
        const fd = new FormData(); fd.append('upload', uploadInp.files[0]);
        try {
            const res = await fetch(UPLOAD_URL,{method:'POST',headers:{'X-CSRF-TOKEN':CSRF,'Accept':'application/json'},body:fd});
            const json = await res.json(); if (!res.ok) throw new Error(json.message ?? 'Upload thất bại');
            const m = json.media; pending = {id:m.id,url:m.url,name:m.name};
            if (selName) selName.textContent = m.name;
            if (confirmBtn) confirmBtn.disabled = false;
            const grid = document.getElementById('modal-media-grid');
            if (grid) {
                const btn = document.createElement('button'); btn.type='button'; btn.className='modal-media-item selected';
                btn.dataset.mediaId=m.id; btn.dataset.mediaUrl=m.url; btn.dataset.mediaName=m.name;
                btn.innerHTML=`<img src="${m.url}" alt="${m.name}"><span>${m.name}</span>`;
                btn.addEventListener('click',()=>{ document.querySelectorAll('.modal-media-item').forEach(i=>i.classList.remove('selected')); btn.classList.add('selected'); pending={id:m.id,url:m.url,name:m.name}; if(selName)selName.textContent=m.name; if(confirmBtn)confirmBtn.disabled=false; });
                grid.prepend(btn);
            }
        } catch(e){ alert(e.message); } finally { uploadProg.hidden=true; uploadInp.value=''; }
    });
    if (confirmBtn) confirmBtn.addEventListener('click', () => {
        if (!pending.id) return;
        hiddenId.value = pending.id;
        previewBox.innerHTML = `<img src="${pending.url}" style="max-width:100%;max-height:100%;object-fit:cover;">`;
        closeModal();
        showToast('✓ Đã đặt ảnh đại diện thành công!', 'success');
    });

    // Toast notification
    function showToast(message, type = 'success', autoClose = 3000) {
        const toast = document.createElement('div');
        const colors = {
            success: '#10b981',
            error: '#ef4444',
            info: '#3b82f6'
        };
        
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${colors[type] || colors.success};
            color: #fff;
            padding: 12px 20px;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            font-size: 14px;
            font-weight: 500;
            z-index: 10000;
            animation: slideIn 0.3s ease-out;
        `;
        toast.textContent = message;
        document.body.appendChild(toast);
        
        if (autoClose > 0) {
            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease-in';
                setTimeout(() => toast.remove(), 300);
            }, autoClose);
        }
        
        return toast; // Return toast element for manual removal
    }

    // 5. SEO COUNTERS
    const seoTitle = document.getElementById('seo-title-input');
    const seoTitleCt = document.getElementById('seo-title-counter');
    const seoDesc = document.getElementById('seo-desc-input');
    const seoDescCt = document.getElementById('seo-desc-counter');
    if (seoTitle && seoTitleCt) {
        const u = () => { 
            const l=seoTitle.value.length; 
            seoTitleCt.innerHTML='Số ký tự: <strong style="color:'+(l>65?'#dc3545':'#e67e22')+'">'+l+'</strong> • Nên nhập tối đa 65 ký tự'; 
        };
        seoTitle.addEventListener('input', u); u();
    }
    if (seoDesc && seoDescCt) {
        const u = () => { 
            const l=seoDesc.value.length; 
            seoDescCt.innerHTML='Số ký tự: <strong style="color:'+(l>100?'#dc3545':'#e67e22')+'">'+l+'</strong> • Nên nhập tối đa 100 ký tự'; 
        };
        seoDesc.addEventListener('input', u); u();
    }

    // 6. FILE ĐÍNH KÈM
    const chooseBtn  = document.getElementById('btn-choose-file');
    const clearBtn   = document.getElementById('btn-clear-file');
    const fileInput2 = document.getElementById('attachment-file-input');
    const filenameBox = document.getElementById('attachment-filename');
    const attachList = document.getElementById('attachment-list');
    
    // Khởi tạo uploadedFiles từ attachments có sẵn (khi edit)
    let uploadedFiles = [];
    <?php if($post->exists && $post->attachments->count()): ?>
        uploadedFiles = [
            <?php $__currentLoopData = $post->attachments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attachment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            {
                id: <?php echo e($attachment->id); ?>,
                name: <?php echo e(json_encode($attachment->name)); ?>,
                url: <?php echo e(json_encode($attachment->url)); ?>,
                mime_type: <?php echo e(json_encode($attachment->mime_type)); ?>,
                size: <?php echo e($attachment->size ?? 0); ?>

            }<?php echo e($loop->last ? '' : ','); ?>

            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        ];
        console.log('Loaded existing files:', uploadedFiles); // Debug
        
        // Update filename box
        if (filenameBox) {
            const count = uploadedFiles.length;
            filenameBox.value = `Đã chọn ${count} file${count > 1 ? 's' : ''}`;
        }
    <?php endif; ?>
    
    // Handle removing existing attachments
    document.addEventListener('click', (e) => {
        if (e.target.closest('.remove-existing-attachment')) {
            const btn = e.target.closest('.remove-existing-attachment');
            const item = btn.closest('.attachment-item');
            const id = parseInt(btn.dataset.id);
            
            if (confirm('Xóa file này?')) {
                // Remove from DOM
                item.remove();
                
                // Remove from uploadedFiles array
                uploadedFiles = uploadedFiles.filter(f => f.id !== id);
                
                // Update filename box
                if (uploadedFiles.length === 0) {
                    attachList.style.display = 'none';
                    if (filenameBox) filenameBox.value = 'Chưa chọn file';
                } else {
                    const count = uploadedFiles.length;
                    if (filenameBox) filenameBox.value = `Đã chọn ${count} file${count > 1 ? 's' : ''}`;
                }
                
                showToast('✓ Đã xóa file', 'success');
            }
        }
    });
    
    if (chooseBtn) chooseBtn.addEventListener('click', () => fileInput2?.click());
    if (clearBtn) clearBtn.addEventListener('click', () => { 
        if (confirm('Xóa tất cả file đính kèm?')) {
            uploadedFiles=[]; 
            if(filenameBox)filenameBox.value=''; 
            renderFiles(); 
            showToast('✓ Đã xóa tất cả file', 'info');
        }
    });
    if (fileInput2) fileInput2.addEventListener('change', async () => {
        const selectedFiles = [...fileInput2.files];
        if (!selectedFiles.length) return;
        
        let successCount = 0;
        for (const file of selectedFiles) {
            // Create progress toast container
            const progressToast = document.createElement('div');
            progressToast.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: #3b82f6;
                color: #fff;
                padding: 16px 20px;
                border-radius: 6px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                font-size: 14px;
                font-weight: 500;
                z-index: 10000;
                min-width: 320px;
                animation: slideIn 0.3s ease-out;
            `;
            
            progressToast.innerHTML = `
                <div style="margin-bottom:8px;">⏳ Đang upload: <strong>${file.name}</strong></div>
                <div style="font-size:12px;margin-bottom:6px;">${formatFileSize(file.size)}</div>
                <div style="background:rgba(255,255,255,0.3);height:8px;border-radius:4px;overflow:hidden;">
                    <div class="progress-bar" style="background:#fff;height:100%;width:0%;transition:width 0.3s ease;"></div>
                </div>
                <div class="progress-text" style="font-size:11px;margin-top:4px;opacity:0.9;">Đang chuẩn bị...</div>
            `;
            
            document.body.appendChild(progressToast);
            const progressBar = progressToast.querySelector('.progress-bar');
            const progressText = progressToast.querySelector('.progress-text');
            
            const fd = new FormData(); 
            fd.append('upload', file);
            
            try {
                const xhr = new XMLHttpRequest();
                
                // Track upload progress
                xhr.upload.addEventListener('progress', (e) => {
                    if (e.lengthComputable) {
                        const percentComplete = Math.round((e.loaded / e.total) * 100);
                        progressBar.style.width = percentComplete + '%';
                        progressText.textContent = `${percentComplete}% (${formatFileSize(e.loaded)} / ${formatFileSize(e.total)})`;
                    }
                });
                
                // Handle completion
                xhr.addEventListener('load', () => {
                    console.log('Upload response status:', xhr.status); // Debug
                    
                    try {
                        const json = JSON.parse(xhr.responseText);
                        console.log('Upload response:', json); // Debug
                        
                        if (xhr.status >= 200 && xhr.status < 300) {
                            const mediaData = json.media || json;
                            console.log('Media data:', mediaData); // Debug
                            
                            uploadedFiles.push(mediaData); 
                            successCount++;
                            
                            // Update toast to success
                            progressToast.style.background = '#10b981';
                            progressToast.innerHTML = `✓ Upload thành công: ${file.name}`;
                            setTimeout(() => {
                                progressToast.style.animation = 'slideOut 0.3s ease-in';
                                setTimeout(() => progressToast.remove(), 300);
                            }, 2000);
                            
                            renderFiles();
                        } else {
                            throw new Error(json.message || `HTTP ${xhr.status}: ${xhr.statusText}`);
                        }
                    } catch (e) {
                        console.error('Parse error:', e);
                        throw new Error('Lỗi xử lý response từ server');
                    }
                });
                
                // Handle errors
                xhr.addEventListener('error', () => {
                    console.error('XHR error');
                    progressToast.style.background = '#ef4444';
                    progressToast.innerHTML = `✗ Lỗi mạng khi upload: ${file.name}`;
                    setTimeout(() => progressToast.remove(), 5000);
                });
                
                xhr.addEventListener('abort', () => {
                    console.log('XHR aborted');
                    progressToast.remove();
                });
                
                // Send request
                xhr.open('POST', UPLOAD_URL);
                xhr.setRequestHeader('X-CSRF-TOKEN', CSRF);
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.send(fd);
                
            } catch(e){ 
                console.error('Upload error:', e); // Debug
                console.error('File details:', {
                    name: file.name,
                    size: file.size,
                    type: file.type
                });
                
                progressToast.style.background = '#ef4444';
                progressToast.innerHTML = `✗ Lỗi upload "${file.name}": ${e.message}`;
                setTimeout(() => progressToast.remove(), 5000);
            }
        }
        
        fileInput2.value = '';
    });
    function renderFiles() {
        if (!attachList) return;
        if (!uploadedFiles.length) { 
            attachList.style.display='none'; 
            if(filenameBox) filenameBox.value='Chưa chọn file'; 
            return; 
        }
        
        attachList.style.display='block'; 
        attachList.innerHTML='';
        
        // Update summary box
        if (filenameBox) {
            const count = uploadedFiles.length;
            filenameBox.value = `Đã chọn ${count} file${count > 1 ? 's' : ''}`;
        }
        
        // Render file list with icons/thumbnails
        uploadedFiles.forEach((f,idx) => {
            const row = document.createElement('div');
            row.style.cssText='display:flex;align-items:center;gap:10px;padding:8px 12px;border:1px solid #e5e7eb;border-radius:4px;margin-bottom:8px;background:#fff;';
            
            // Get file extension and MIME type
            const ext = (f.name || '').split('.').pop().toLowerCase();
            const mime = f.mime_type || '';
            
            // Determine file type from MIME or extension
            const isImage = mime.startsWith('image/') || ['jpg','jpeg','png','gif','webp','svg','bmp'].includes(ext);
            const isVideo = mime.startsWith('video/') || ['mp4','avi','mov','wmv','webm','mkv'].includes(ext);
            const isPDF = mime === 'application/pdf' || ext === 'pdf';
            const isWord = mime.includes('word') || ['doc','docx'].includes(ext);
            const isExcel = mime.includes('excel') || mime.includes('spreadsheet') || ['xls','xlsx'].includes(ext);
            
            let thumbnailHTML = '';
            
            if (isImage && f.url) {
                // Show actual image thumbnail - clickable to preview
                thumbnailHTML = `<img src="${f.url}" 
                                      style="width:48px;height:48px;object-fit:cover;border-radius:4px;border:1px solid #e5e7eb;cursor:pointer;" 
                                      onclick="previewImage('${f.url}', '${(f.name || '').replace(/'/g, "\\'")}')"
                                      onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                 <div style="display:none;width:48px;height:48px;align-items:center;justify-content:center;background:#10b981;color:#fff;border-radius:4px;font-size:20px;"><i class="fa-solid fa-image"></i></div>`;
            } else if (isImage) {
                // Fallback image icon if URL missing
                thumbnailHTML = `<div style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;background:#10b981;color:#fff;border-radius:4px;font-size:20px;"><i class="fa-solid fa-image"></i></div>`;
            } else if (isVideo) {
                thumbnailHTML = `<div style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;background:#8b5cf6;color:#fff;border-radius:4px;font-size:20px;"><i class="fa-solid fa-video"></i></div>`;
            } else if (isPDF) {
                thumbnailHTML = `<div style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;background:#ef4444;color:#fff;border-radius:4px;font-size:20px;cursor:pointer;"
                                      onclick="previewPDF('${f.url}', '${(f.name || '').replace(/'/g, "\\'")}')"><i class="fa-solid fa-file-pdf"></i></div>`;
            } else if (isWord) {
                thumbnailHTML = `<div style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;background:#3b82f6;color:#fff;border-radius:4px;font-size:20px;"><i class="fa-solid fa-file-word"></i></div>`;
            } else if (isExcel) {
                thumbnailHTML = `<div style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;background:#10b981;color:#fff;border-radius:4px;font-size:20px;"><i class="fa-solid fa-file-excel"></i></div>`;
            } else {
                // Generic file icon
                thumbnailHTML = `<div style="width:48px;height:48px;display:flex;align-items:center;justify-content:center;background:#6b7280;color:#fff;border-radius:4px;font-size:20px;"><i class="fa-solid fa-file"></i></div>`;
            }
            
            row.innerHTML=`
                ${thumbnailHTML}
                <div style="flex:1;min-width:0;">
                    <div style="font-size:13px;font-weight:500;color:#1f2937;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${f.name || 'Unnamed file'}</div>
                    <div style="font-size:11px;color:#6b7280;margin-top:2px;">${formatFileSize(f.size || 0)} · ${ext.toUpperCase()}</div>
                </div>
                <input type="hidden" name="attachment_ids[]" value="${f.id}">
                <button type="button" class="remove-attachment" style="padding:4px 10px;background:#ef4444;color:#fff;border:0;border-radius:3px;font-size:11px;cursor:pointer;white-space:nowrap;">
                    <i class="fa-solid fa-times"></i> Xóa
                </button>
            `;
            
            row.querySelector('.remove-attachment').addEventListener('click',()=>{ 
                uploadedFiles.splice(idx,1); 
                renderFiles(); 
                showToast('✓ Đã xóa file', 'success');
            });
            attachList.appendChild(row);
        });
    }
    
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 B';
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round((bytes / Math.pow(k, i)) * 100) / 100 + ' ' + sizes[i];
    }

    // Image preview popup
    window.previewImage = function(url, name) {
        const modal = document.createElement('div');
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.9);
            z-index: 10001;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            animation: fadeIn 0.2s ease-out;
        `;
        
        modal.innerHTML = `
            <div style="position:relative;max-width:90vw;max-height:90vh;display:flex;flex-direction:column;background:#fff;border-radius:8px;overflow:hidden;">
                <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px;background:#f9fafb;border-bottom:1px solid #e5e7eb;">
                    <h3 style="margin:0;font-size:14px;font-weight:600;color:#1f2937;">${name}</h3>
                    <button onclick="this.closest('[style*=fixed]').remove()" 
                            style="background:transparent;border:0;font-size:24px;color:#6b7280;cursor:pointer;padding:0;line-height:1;width:28px;height:28px;display:flex;align-items:center;justify-content:center;">
                        ×
                    </button>
                </div>
                <div style="flex:1;overflow:auto;display:flex;align-items:center;justify-content:center;padding:20px;background:#f9fafb;">
                    <img src="${url}" style="max-width:100%;max-height:80vh;object-fit:contain;border-radius:4px;box-shadow:0 4px 12px rgba(0,0,0,0.1);">
                </div>
                <div style="padding:12px 16px;background:#f9fafb;border-top:1px solid #e5e7eb;display:flex;gap:10px;justify-content:flex-end;">
                    <a href="${url}" target="_blank" 
                       style="padding:8px 16px;background:#0b7cbf;color:#fff;text-decoration:none;border-radius:4px;font-size:13px;font-weight:500;">
                        <i class="fa-solid fa-external-link-alt"></i> Mở tab mới
                    </a>
                    <button onclick="this.closest('[style*=fixed]').remove()" 
                            style="padding:8px 16px;background:#6b7280;color:#fff;border:0;border-radius:4px;font-size:13px;font-weight:500;cursor:pointer;">
                        Đóng
                    </button>
                </div>
            </div>
        `;
        
        // Close on backdrop click
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.remove();
        });
        
        // Close on ESC key
        const escHandler = (e) => {
            if (e.key === 'Escape') {
                modal.remove();
                document.removeEventListener('keydown', escHandler);
            }
        };
        document.addEventListener('keydown', escHandler);
        
        document.body.appendChild(modal);
    };

    // PDF preview popup
    window.previewPDF = function(url, name) {
        const modal = document.createElement('div');
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.95);
            z-index: 10001;
            display: flex;
            flex-direction: column;
            animation: fadeIn 0.2s ease-out;
        `;
        
        modal.innerHTML = `
            <div style="display:flex;justify-content:space-between;align-items:center;padding:14px 24px;background:#1f2937;border-bottom:2px solid #374151;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <div style="width:40px;height:40px;display:flex;align-items:center;justify-content:center;background:#ef4444;color:#fff;border-radius:6px;font-size:20px;">
                        <i class="fa-solid fa-file-pdf"></i>
                    </div>
                    <div>
                        <h3 style="margin:0;font-size:16px;font-weight:600;color:#fff;">${name}</h3>
                        <p style="margin:0;font-size:12px;color:#9ca3af;">Xem trước tài liệu PDF</p>
                    </div>
                </div>
                <div style="display:flex;gap:12px;">
                    <a href="${url}" download="${name}"
                       style="padding:9px 18px;background:#10b981;color:#fff;text-decoration:none;border-radius:6px;font-size:13px;font-weight:600;display:inline-flex;align-items:center;gap:8px;transition:all .2s;"
                       onmouseover="this.style.background='#059669';this.style.transform='translateY(-1px)'" 
                       onmouseout="this.style.background='#10b981';this.style.transform='translateY(0)'">
                        <i class="fa-solid fa-download"></i> Tải xuống
                    </a>
                    <a href="${url}" target="_blank" 
                       style="padding:9px 18px;background:#3b82f6;color:#fff;text-decoration:none;border-radius:6px;font-size:13px;font-weight:600;display:inline-flex;align-items:center;gap:8px;transition:all .2s;"
                       onmouseover="this.style.background='#2563eb';this.style.transform='translateY(-1px)'" 
                       onmouseout="this.style.background='#3b82f6';this.style.transform='translateY(0)'">
                        <i class="fa-solid fa-external-link-alt"></i> Mở tab mới
                    </a>
                    <button onclick="this.closest('[style*=fixed]').remove()" 
                            style="padding:9px 18px;background:#6b7280;color:#fff;border:0;border-radius:6px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:8px;transition:all .2s;"
                            onmouseover="this.style.background='#4b5563';this.style.transform='translateY(-1px)'" 
                            onmouseout="this.style.background='#6b7280';this.style.transform='translateY(0)'">
                        <i class="fa-solid fa-times"></i> Đóng (ESC)
                    </button>
                </div>
            </div>
            <div style="flex:1;overflow:hidden;background:#374151;padding:16px;display:flex;align-items:center;justify-content:center;">
                <div style="width:100%;height:100%;max-width:1400px;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,0.5);">
                    <iframe src="${url}#view=FitV&toolbar=1&navpanes=0&scrollbar=1&zoom=page-width" 
                            style="width:100%;height:100%;border:0;display:block;"
                            type="application/pdf">
                    </iframe>
                </div>
            </div>
            <div style="padding:10px 24px;background:#1f2937;border-top:2px solid #374151;display:flex;justify-content:center;align-items:center;">
                <p style="margin:0;font-size:12px;color:#9ca3af;">
                    <i class="fa-solid fa-info-circle"></i> Nhấn <strong style="color:#fff;">ESC</strong> hoặc click ngoài vùng xem để đóng. Nếu PDF không hiển thị, hãy mở bằng tab mới.
                </p>
            </div>
        `;
        
        // Close on backdrop click
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.remove();
        });
        
        // Close on ESC key
        const escHandler = (e) => {
            if (e.key === 'Escape') {
                modal.remove();
                document.removeEventListener('keydown', escHandler);
            }
        };
        document.addEventListener('keydown', escHandler);
        
        document.body.appendChild(modal);
    };

});
</script>
<?php $__env->stopPush(); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\dean1665\resources\views/admin/posts/form.blade.php ENDPATH**/ ?>